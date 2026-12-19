// pages/devices.js — listado filtrable/paginado y drawer de detalle con baúl.

import { api, normalizeList, url } from '../api.js';
import {
    escapeHtml,
    icon,
    toast,
    copyText,
    confirmDialog,
    openDrawer,
    formatDateTime,
    formatRelative,
    formatBytes,
    paginationHtml,
    resolvePageClick,
    debounce,
} from '../ui.js';

const PER_PAGE = 25;
const REVEAL_TIMEOUT_MS = 20000;

export function init() {
    const root = document.getElementById('devices-root');
    if (!root) {
        return;
    }

    const searchInput = document.getElementById('devices-q');
    const statusButtons = Array.from(root.querySelectorAll('[data-status]'));
    const refreshBtn = document.getElementById('devices-refresh');
    const importAbBtn = document.getElementById('devices-import-ab');
    const tableWrap = document.getElementById('devices-table-wrap');
    const paginationEl = document.getElementById('devices-pagination');

    const state = {
        q: '',
        status: 'all',
        page: 1,
        pages: 1,
        total: 0,
        items: [],
        loading: false,
        seq: 0,
    };

    /* ------------------------------------------------------------------ */
    /* URL y filtros                                                       */
    /* ------------------------------------------------------------------ */

    const initialParams = new URLSearchParams(window.location.search);
    const initialQuery = initialParams.get('q') || '';
    const initialStatusRaw = initialParams.get('status') || 'all';
    const initialStatus = ['all', 'online', 'offline'].includes(initialStatusRaw) ? initialStatusRaw : 'all';
    const initialPageRaw = parseInt(initialParams.get('page') || '1', 10);
    const initialPage = Number.isFinite(initialPageRaw) && initialPageRaw > 0 ? initialPageRaw : 1;

    state.q = initialQuery;
    state.status = initialStatus;
    state.page = initialPage;
    if (searchInput) {
        searchInput.value = state.q;
    }

    function syncStatusButtons() {
        statusButtons.forEach((btn) => {
            const active = btn.dataset.status === state.status;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', String(active));
        });
    }

    function syncUrl() {
        const params = new URLSearchParams();
        if (state.q) {
            params.set('q', state.q);
        }
        if (state.status !== 'all') {
            params.set('status', state.status);
        }
        if (state.page > 1) {
            params.set('page', String(state.page));
        }
        const query = params.toString();
        window.history.replaceState(null, '', query ? `${window.location.pathname}?${query}` : window.location.pathname);
    }

    /* ------------------------------------------------------------------ */
    /* Render de tabla                                                     */
    /* ------------------------------------------------------------------ */

    function onlineBadge(online) {
        return online
            ? '<span class="badge badge-success"><span class="badge-dot"></span>En línea</span>'
            : '<span class="badge badge-neutral"><span class="badge-dot"></span>Fuera de línea</span>';
    }

    function tableSkeleton() {
        const rows = Array.from({ length: 6 }, () => `
            <tr class="skeleton-row" aria-hidden="true">
                <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
            </tr>`).join('');
        tableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Equipo</th>
                        <th scope="col">ID</th>
                        <th scope="col">Hostname</th>
                        <th scope="col">SO</th>
                        <th scope="col">Último visto</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
        paginationEl.innerHTML = '';
    }

    function renderError(message) {
        tableWrap.innerHTML = `
            <div class="empty">
                <span class="empty-icon">${icon('alert')}</span>
                <p class="empty-title">No se pudieron cargar los equipos</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary" data-action="retry">${icon('refresh', 'icon icon-sm')}<span>Reintentar</span></button>
            </div>`;
        paginationEl.innerHTML = '';
    }

    function renderEmpty() {
        const filtered = Boolean(state.q) || state.status !== 'all';
        if (filtered) {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('search')}</span>
                    <p class="empty-title">Sin resultados</p>
                    <p class="empty-text">No hay equipos que coincidan con los filtros actuales.</p>
                    <button type="button" class="btn btn-secondary" data-action="clear-filters">Limpiar filtros</button>
                </div>`;
        } else {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('devices')}</span>
                    <p class="empty-title">Aún no hay equipos registrados</p>
                    <p class="empty-text">Cuando un cliente RustDesk se conecte con la URL de la API aparecerá en esta lista.</p>
                    <a class="btn btn-secondary" href="${escapeHtml(url('panel'))}">Ver guía de conexión</a>
                </div>`;
        }
        paginationEl.innerHTML = '';
    }

    function renderTable() {
        if (!state.items.length) {
            renderEmpty();
            return;
        }

        const rows = state.items.map((device) => {
            const id = device.id;
            const name = device.alias || device.hostname || device.rustdesk_id || 'Equipo sin alias';
            const nameAttr = escapeHtml(name);
            const subParts = [];
            if (device.hostname && device.alias) {
                subParts.push(device.hostname);
            }
            if (device.client_name) {
                subParts.push(device.client_name);
            }
            if (!subParts.length && device.username) {
                subParts.push(device.username);
            }
            const credentials = Number(device.credentials_count) || 0;
            const credBadge = credentials > 0
                ? `<span class="cred-count" title="${credentials} ${credentials === 1 ? 'credencial guardada' : 'credenciales guardadas'}">${icon('key', 'icon icon-xs')}${escapeHtml(String(credentials))}</span>`
                : '';
            return `<tr class="row-clickable" data-device-id="${escapeHtml(String(id))}" tabindex="0" aria-label="Abrir detalles de ${nameAttr}">
                <td>
                    <div class="cell-main">${escapeHtml(name)}${credBadge}</div>
                    ${subParts.length ? `<div class="cell-sub">${escapeHtml(subParts.join(' · '))}</div>` : ''}
                </td>
                <td><span class="mono">${escapeHtml(device.rustdesk_id || '—')}</span></td>
                <td>${escapeHtml(device.hostname || '—')}</td>
                <td>${escapeHtml(device.os || '—')}</td>
                <td title="${escapeHtml(formatDateTime(device.last_seen_at))}">${escapeHtml(formatRelative(device.last_seen_at))}</td>
                <td>${onlineBadge(Boolean(device.online))}</td>
                <td class="cell-actions">
                    <button type="button" class="icon-btn icon-btn-sm" data-action="open-device" data-id="${escapeHtml(String(id))}" aria-label="Ver detalles de ${nameAttr}" title="Detalles">${icon('eye', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm" data-action="copy-id" data-id="${escapeHtml(device.rustdesk_id || '')}" aria-label="Copiar ID de ${nameAttr}" title="Copiar ID">${icon('copy', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-action="delete-device-row" data-id="${escapeHtml(String(id))}" data-name="${nameAttr}" aria-label="Eliminar ${nameAttr}" title="Eliminar">${icon('trash', 'icon icon-sm')}</button>
                </td>
            </tr>`;
        }).join('');

        tableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Equipo</th>
                        <th scope="col">ID</th>
                        <th scope="col">Hostname</th>
                        <th scope="col">SO</th>
                        <th scope="col">Último visto</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
        paginationEl.innerHTML = paginationHtml(state.page, state.pages, state.total);
    }

    async function load({ background = false } = {}) {
        const seq = ++state.seq;
        state.loading = true;
        syncUrl();
        if (!background) {
            tableSkeleton();
        }
        try {
            const response = await api.get('panel/api/devices', {
                query: {
                    q: state.q,
                    status: state.status,
                    page: state.page,
                    per_page: PER_PAGE,
                },
            });
            if (seq !== state.seq) {
                return;
            }
            const list = normalizeList(response, state.page, PER_PAGE);
            state.items = list.items;
            state.total = list.total;
            state.page = list.page;
            state.pages = list.pages;
            state.loading = false;
            renderTable();
        } catch (error) {
            if (seq !== state.seq) {
                return;
            }
            state.loading = false;
            const message = error && error.message ? error.message : 'Error desconocido.';
            if (background) {
                toast(message, 'error');
            } else {
                renderError(message);
            }
        }
    }

    function clearFilters() {
        state.q = '';
        state.status = 'all';
        state.page = 1;
        if (searchInput) {
            searchInput.value = '';
        }
        syncStatusButtons();
        load();
    }

    /* ------------------------------------------------------------------ */
    /* Baúl y drawer de detalle                                            */
    /* ------------------------------------------------------------------ */

    let drawer = null;
    let drawerDevice = null;
    let drawerCreds = [];
    const drawerTimers = new Map();
    let drawerSeq = 0;
    let currentDeviceId = null;

    function clearDrawerTimers() {
        for (const timer of drawerTimers.values()) {
            window.clearTimeout(timer);
        }
        drawerTimers.clear();
    }

    function resetDrawerState() {
        clearDrawerTimers();
        drawer = null;
        drawerDevice = null;
        drawerCreds = [];
        currentDeviceId = null;
    }

    function closeDrawer() {
        drawerSeq += 1;
        const active = drawer;
        drawer = null;
        if (active) {
            active.close();
        }
        resetDrawerState();
    }

    function normalizeCreds(payload) {
        if (Array.isArray(payload)) {
            return payload;
        }
        if (payload && Array.isArray(payload.data)) {
            return payload.data;
        }
        if (payload && Array.isArray(payload.credentials)) {
            return payload.credentials;
        }
        return [];
    }

    function drawerLoadingHtml() {
        return `<div class="drawer-loading" aria-hidden="true">
            <span class="skeleton skeleton-text"></span>
            <span class="skeleton skeleton-text"></span>
            <span class="skeleton skeleton-block"></span>
            <span class="skeleton skeleton-text"></span>
            <span class="skeleton skeleton-text"></span>
            <span class="skeleton skeleton-block"></span>
        </div>`;
    }

    function updateDrawerHeader() {
        if (!drawer || !drawerDevice) {
            return;
        }
        const device = drawerDevice;
        const name = device.alias || device.hostname || device.rustdesk_id || 'Equipo';
        drawer.setTitle(name, device.rustdesk_id ? `ID ${device.rustdesk_id}` : '');
    }

    function renderCredentials() {
        const list = drawer ? drawer.el.querySelector('#cred-list') : null;
        if (!list) {
            return;
        }
        if (!drawerCreds.length) {
            list.innerHTML = `
                <div class="empty empty-sm">
                    <span class="empty-icon">${icon('key')}</span>
                    <p class="empty-title">Sin credenciales guardadas</p>
                    <p class="empty-text">Guarda contraseñas del equipo cifradas en el servidor.</p>
                </div>`;
            return;
        }

        list.innerHTML = drawerCreds.map((cred) => {
            const id = String(cred.id ?? '');
            const idAttr = escapeHtml(id);
            const label = cred.label || 'Sin etiqueta';
            const labelAttr = escapeHtml(label);
            return `<article class="cred-item" data-cred-id="${idAttr}">
                <div class="cred-info">
                    <p class="cred-label">${escapeHtml(label)}</p>
                    <p class="cred-meta">Creada ${escapeHtml(formatDateTime(cred.created_at))}</p>
                    <p class="cred-secret-wrap"><code class="cred-secret mono" data-cred-secret hidden></code></p>
                </div>
                <div class="cred-actions">
                    <button type="button" class="btn btn-secondary btn-sm" data-drawer-action="reveal-cred" data-cred-id="${idAttr}" aria-pressed="false">
                        ${icon('eye', 'icon icon-sm')}
                        <span>Revelar</span>
                    </button>
                    <button type="button" class="icon-btn icon-btn-sm" data-drawer-action="copy-cred" data-cred-id="${idAttr}" aria-label="Copiar secreto de ${labelAttr}" title="Copiar">${icon('copy', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-drawer-action="delete-cred" data-cred-id="${idAttr}" aria-label="Eliminar credencial ${labelAttr}" title="Eliminar">${icon('trash', 'icon icon-sm')}</button>
                </div>
            </article>`;
        }).join('');
    }

    function renderDrawerBody() {
        if (!drawer || !drawerDevice) {
            return;
        }
        clearDrawerTimers();
        const d = drawerDevice;
        const notesValue = escapeHtml(d.notes || '');
        const panelUser = d.user ? (d.user.display_name || d.user.username) : '';

        drawer.body.innerHTML = `
            <section class="drawer-section">
                <div class="drawer-section-head">
                    <h3>Información del equipo</h3>
                    ${d.online
                        ? '<span class="badge badge-success"><span class="badge-dot"></span>En línea</span>'
                        : '<span class="badge badge-neutral"><span class="badge-dot"></span>Fuera de línea</span>'}
                </div>
                <dl class="facts">
                    <div class="fact">
                        <dt>ID RustDesk</dt>
                        <dd class="fact-inline">
                            <span class="mono">${escapeHtml(d.rustdesk_id || '—')}</span>
                            <button type="button" class="icon-btn icon-btn-sm" data-drawer-action="copy-id" aria-label="Copiar ID RustDesk" title="Copiar ID">${icon('copy', 'icon icon-sm')}</button>
                            <button type="button" class="icon-btn icon-btn-sm" data-drawer-action="add-to-ab" aria-label="Añadir a mi libreta" title="Añadir a mi libreta">${icon('addressbook', 'icon icon-sm')}</button>
                        </dd>
                    </div>
                    <div class="fact"><dt>Alias</dt><dd>${escapeHtml(d.alias || '—')}</dd></div>
                    <div class="fact"><dt>Cliente</dt><dd>${escapeHtml(d.client_name || '—')}</dd></div>
                    <div class="fact"><dt>Hostname</dt><dd>${escapeHtml(d.hostname || '—')}</dd></div>
                    <div class="fact"><dt>Usuario del sistema</dt><dd>${escapeHtml(d.username || '—')}</dd></div>
                    <div class="fact"><dt>Sistema operativo</dt><dd>${escapeHtml(d.os || '—')}</dd></div>
                    <div class="fact"><dt>CPU</dt><dd>${escapeHtml(d.cpu || '—')}</dd></div>
                    <div class="fact"><dt>Memoria</dt><dd>${escapeHtml(formatBytes(d.memory))}</dd></div>
                    <div class="fact"><dt>Versión RustDesk</dt><dd>${escapeHtml(d.version || '—')}</dd></div>
                    <div class="fact"><dt>Última IP</dt><dd class="mono">${escapeHtml(d.last_ip || '—')}</dd></div>
                    <div class="fact"><dt>Primer avistamiento</dt><dd>${escapeHtml(formatDateTime(d.first_seen_at))}</dd></div>
                    <div class="fact"><dt>Último latido</dt><dd title="${escapeHtml(formatDateTime(d.last_seen_at))}">${escapeHtml(formatRelative(d.last_seen_at))}</dd></div>
                    <div class="fact"><dt>Usuario del panel</dt><dd>${escapeHtml(panelUser || '—')}</dd></div>
                    <div class="fact"><dt>UUID</dt><dd class="mono">${escapeHtml(d.uuid || '—')}</dd></div>
                    ${d.notes ? `<div class="fact fact-wide"><dt>Notas</dt><dd class="pre-wrap">${escapeHtml(d.notes)}</dd></div>` : ''}
                </dl>
            </section>

            <section class="drawer-section">
                <h3>Editar equipo</h3>
                <form id="device-edit-form" class="form-stack">
                    <div class="field">
                        <label for="device-alias">Alias</label>
                        <input class="input" id="device-alias" name="alias" type="text" maxlength="190" value="${escapeHtml(d.alias || '')}">
                    </div>
                    <div class="field">
                        <label for="device-client">Cliente</label>
                        <input class="input" id="device-client" name="client_name" type="text" maxlength="190" value="${escapeHtml(d.client_name || '')}">
                        <p class="hint">Empresa, grupo o persona a la que pertenece el equipo.</p>
                    </div>
                    <div class="field">
                        <label for="device-notes">Notas</label>
                        <textarea class="textarea" id="device-notes" name="notes" rows="3">${notesValue}</textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            ${icon('check', 'icon icon-sm')}
                            <span>Guardar cambios</span>
                        </button>
                    </div>
                </form>
            </section>

            <section class="drawer-section">
                <div class="drawer-section-head">
                    <h3>Baúl de credenciales</h3>
                    <button type="button" class="btn btn-secondary btn-sm" data-drawer-action="toggle-cred-form" aria-expanded="false" aria-controls="cred-add-form">
                        ${icon('plus', 'icon icon-sm')}
                        <span>Agregar</span>
                    </button>
                </div>
                <form id="cred-add-form" class="form-stack cred-form" hidden>
                    <div class="field">
                        <label for="cred-label">Etiqueta</label>
                        <input class="input" id="cred-label" name="label" type="text" required maxlength="128" placeholder="Ej.: Administrador, RDP, Router" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="cred-secret">Contraseña o secreto</label>
                        <div class="password-field">
                            <input class="input" id="cred-secret" name="secret" type="password" required autocomplete="new-password" placeholder="Se guardará cifrado">
                            <button type="button" class="icon-btn password-toggle" data-drawer-action="toggle-secret" aria-label="Mostrar secreto" aria-pressed="false">
                                ${icon('eye', 'icon icon-eye')}
                                ${icon('eye-off', 'icon icon-eye-off')}
                            </button>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Guardar credencial</button>
                        <button type="button" class="btn btn-ghost btn-sm" data-drawer-action="toggle-cred-form">Cancelar</button>
                    </div>
                </form>
                <div id="cred-list" class="cred-list"></div>
            </section>

            <section class="drawer-section drawer-danger-zone">
                <h3>Zona peligrosa</h3>
                <p class="hint">Eliminar el equipo lo quita del panel de forma permanente.</p>
                <div>
                    <button type="button" class="btn btn-danger btn-sm" data-drawer-action="delete-device">
                        ${icon('trash', 'icon icon-sm')}
                        <span>Eliminar equipo</span>
                    </button>
                </div>
            </section>
        `;
        updateDrawerHeader();
        renderCredentials();
    }

    function findCredItem(credId) {
        if (!drawer) {
            return null;
        }
        const target = String(credId);
        return Array.from(drawer.el.querySelectorAll('.cred-item')).find((el) => el.dataset.credId === target) || null;
    }

    function setCredentialVisibility(credId, visible) {
        const item = findCredItem(credId);
        if (!item) {
            return;
        }
        const button = item.querySelector('[data-drawer-action="reveal-cred"]');
        const code = item.querySelector('.cred-secret');
        if (button) {
            button.setAttribute('aria-pressed', String(visible));
            const label = button.querySelector('span');
            if (label) {
                label.textContent = visible ? 'Ocultar' : 'Revelar';
            }
        }
        if (code && !visible) {
            code.hidden = true;
            code.textContent = '';
        }
    }

    async function fetchSecret(credId) {
        const response = await api.post(`panel/api/credentials/${encodeURIComponent(credId)}/reveal`);
        if (typeof response === 'string') {
            return response;
        }
        if (response && typeof response === 'object') {
            const value = response.secret ?? response.password ?? response.value;
            return value === undefined || value === null ? '' : String(value);
        }
        return '';
    }

    async function handleReveal(credId) {
        const item = findCredItem(credId);
        if (!item) {
            return;
        }
        const button = item.querySelector('[data-drawer-action="reveal-cred"]');
        const code = item.querySelector('.cred-secret');
        if (!button || !code) {
            return;
        }
        const key = String(credId);
        if (!code.hidden) {
            const timer = drawerTimers.get(key);
            if (timer) {
                window.clearTimeout(timer);
                drawerTimers.delete(key);
            }
            setCredentialVisibility(credId, false);
            return;
        }

        button.disabled = true;
        try {
            const secret = await fetchSecret(credId);
            if (!drawer || !findCredItem(credId)) {
                return;
            }
            code.textContent = secret || '(vacío)';
            code.hidden = false;
            setCredentialVisibility(credId, true);
            const existing = drawerTimers.get(key);
            if (existing) {
                window.clearTimeout(existing);
            }
            const timeout = window.setTimeout(() => {
                if (findCredItem(credId)) {
                    setCredentialVisibility(credId, false);
                }
                drawerTimers.delete(key);
            }, REVEAL_TIMEOUT_MS);
            drawerTimers.set(key, timeout);
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo revelar la credencial', 'error');
        } finally {
            if (button.isConnected) {
                button.disabled = false;
            }
        }
    }

    async function handleCopyCred(credId) {
        try {
            const secret = await fetchSecret(credId);
            if (!secret) {
                toast('La credencial está vacía', 'warning');
                return;
            }
            copyText(secret, 'Secreto copiado');
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo obtener el secreto', 'error');
        }
    }

    async function handleDeleteCred(credId) {
        const cred = drawerCreds.find((item) => String(item.id) === String(credId));
        const label = cred && cred.label ? cred.label : 'Sin etiqueta';
        const confirmed = await confirmDialog({
            title: 'Eliminar credencial',
            message: `¿Eliminar la credencial «${label}»? Esta acción no se puede deshacer.`,
            confirmText: 'Eliminar',
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/credentials/${encodeURIComponent(credId)}`);
            toast('Credencial eliminada', 'success');
            const key = String(credId);
            const timer = drawerTimers.get(key);
            if (timer) {
                window.clearTimeout(timer);
                drawerTimers.delete(key);
            }
            drawerCreds = drawerCreds.filter((item) => String(item.id) !== key);
            if (drawerDevice) {
                drawerDevice.credentials_count = Math.max(0, (Number(drawerDevice.credentials_count) || 0) - 1);
            }
            renderCredentials();
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo eliminar la credencial', 'error');
        }
    }

    async function saveDevice(form) {
        if (!drawerDevice) {
            return;
        }
        const previous = drawerDevice;
        const data = new FormData(form);
        const payload = {
            alias: String(data.get('alias') || '').trim(),
            client_name: String(data.get('client_name') || '').trim(),
            notes: String(data.get('notes') || ''),
        };
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
            submit.disabled = true;
        }
        try {
            const updated = await api.put(`panel/api/devices/${encodeURIComponent(previous.id)}`, payload);
            toast('Equipo actualizado', 'success');
            if (drawer) {
                drawerDevice = updated && typeof updated === 'object'
                    ? { ...previous, ...payload, ...updated }
                    : { ...previous, ...payload };
                renderDrawerBody();
            }
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo guardar el equipo', 'error');
            if (submit && submit.isConnected) {
                submit.disabled = false;
            }
        }
    }

    async function addCredential(form) {
        if (!drawerDevice || !drawer) {
            return;
        }
        const data = new FormData(form);
        const label = String(data.get('label') || '').trim();
        const secret = String(data.get('secret') || '');
        if (!label || !secret) {
            toast('Indica una etiqueta y el secreto', 'warning');
            return;
        }
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
            submit.disabled = true;
        }
        try {
            await api.post(`panel/api/devices/${encodeURIComponent(drawerDevice.id)}/credentials`, { label, secret });
            toast('Credencial guardada', 'success');
            form.reset();
            form.hidden = true;
            const headBtn = drawer.el.querySelector('.drawer-section-head [data-drawer-action="toggle-cred-form"]');
            if (headBtn) {
                headBtn.setAttribute('aria-expanded', 'false');
            }
            const creds = await api.get(`panel/api/devices/${encodeURIComponent(drawerDevice.id)}/credentials`);
            if (drawer) {
                drawerCreds = normalizeCreds(creds);
                if (drawerDevice) {
                    drawerDevice.credentials_count = drawerCreds.length;
                }
                renderCredentials();
            }
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo guardar la credencial', 'error');
            if (submit && submit.isConnected) {
                submit.disabled = false;
            }
        }
    }

    async function deleteDevice(id, name, afterDelete) {
        const confirmed = await confirmDialog({
            title: 'Eliminar equipo',
            message: `¿Eliminar «${name}» del panel? Esta acción no se puede deshacer.`,
            confirmText: 'Eliminar equipo',
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/devices/${encodeURIComponent(id)}`);
            toast('Equipo eliminado', 'success');
            if (typeof afterDelete === 'function') {
                afterDelete();
            }
            load();
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo eliminar el equipo', 'error');
        }
    }

    function toggleCredForm() {
        if (!drawer) {
            return;
        }
        const form = drawer.el.querySelector('#cred-add-form');
        if (!form) {
            return;
        }
        const willShow = form.hidden;
        form.hidden = !willShow;
        const headBtn = drawer.el.querySelector('.drawer-section-head [data-drawer-action="toggle-cred-form"]');
        if (headBtn) {
            headBtn.setAttribute('aria-expanded', String(willShow));
        }
        if (willShow) {
            const labelInput = form.querySelector('#cred-label');
            if (labelInput) {
                labelInput.focus();
            }
        }
    }

    function toggleSecretInput(button) {
        const field = button.closest('.password-field');
        const input = field ? field.querySelector('input') : null;
        if (!input) {
            return;
        }
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Ocultar secreto' : 'Mostrar secreto');
    }

    async function addDeviceToAddressBook(device) {
        if (!device || !device.id) {
            return;
        }
        try {
            const result = await api.post(`panel/api/devices/${encodeURIComponent(device.id)}/addressbook`);
            const created = Boolean(result && result.created);
            toast(created ? 'Equipo añadido a tu libreta' : 'El equipo ya estaba en tu libreta', created ? 'success' : 'info');
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo añadir a la libreta', 'error');
        }
    }

    async function importDevicesToAddressBook() {
        if (!importAbBtn) {
            return;
        }
        importAbBtn.disabled = true;
        try {
            const result = await api.post('panel/api/addressbook/import');
            const added = Number(result && result.added) || 0;
            const existing = Number(result && result.existing) || 0;
            if (added > 0) {
                toast(`${added} equipo(s) añadido(s) a tu libreta`, 'success');
            } else if (existing > 0) {
                toast('Los equipos ya estaban en tu libreta', 'info');
            } else {
                toast('No hay equipos para importar', 'info');
            }
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudieron importar los equipos', 'error');
        } finally {
            importAbBtn.disabled = false;
        }
    }

    function bindDrawerEvents(el) {
        el.addEventListener('click', (event) => {
            const button = event.target.closest('[data-drawer-action]');
            if (!button) {
                return;
            }
            const action = button.dataset.drawerAction;
            if (action === 'copy-id') {
                if (drawerDevice && drawerDevice.rustdesk_id) {
                    copyText(drawerDevice.rustdesk_id, 'ID copiado');
                }
            } else if (action === 'add-to-ab') {
                if (drawerDevice) {
                    addDeviceToAddressBook(drawerDevice);
                }
            } else if (action === 'toggle-cred-form') {
                toggleCredForm();
            } else if (action === 'toggle-secret') {
                toggleSecretInput(button);
            } else if (action === 'reveal-cred') {
                handleReveal(button.dataset.credId);
            } else if (action === 'copy-cred') {
                handleCopyCred(button.dataset.credId);
            } else if (action === 'delete-cred') {
                handleDeleteCred(button.dataset.credId);
            } else if (action === 'delete-device') {
                if (drawerDevice) {
                    const name = drawerDevice.alias || drawerDevice.hostname || drawerDevice.rustdesk_id || 'este equipo';
                    deleteDevice(drawerDevice.id, name, () => closeDrawer());
                }
            } else if (action === 'retry') {
                if (currentDeviceId !== null) {
                    openDevice(currentDeviceId);
                }
            }
        });

        el.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            if (form.id === 'device-edit-form') {
                event.preventDefault();
                saveDevice(form);
            } else if (form.id === 'cred-add-form') {
                event.preventDefault();
                addCredential(form);
            }
        });
    }

    async function openDevice(id) {
        closeDrawer();
        const seq = ++drawerSeq;
        currentDeviceId = id;
        const controller = openDrawer({
            title: 'Equipo',
            subtitle: '',
            body: drawerLoadingHtml(),
            onClose: () => {
                if (seq === drawerSeq) {
                    resetDrawerState();
                }
            },
        });
        drawer = controller;
        bindDrawerEvents(controller.el);

        try {
            const [device, creds] = await Promise.all([
                api.get(`panel/api/devices/${encodeURIComponent(id)}`),
                api.get(`panel/api/devices/${encodeURIComponent(id)}/credentials`),
            ]);
            if (seq !== drawerSeq || !drawer) {
                return;
            }
            if (!device || typeof device !== 'object') {
                throw new Error('No se encontró el equipo.');
            }
            drawerDevice = device;
            drawerCreds = normalizeCreds(creds);
            renderDrawerBody();
        } catch (error) {
            if (seq !== drawerSeq || !drawer) {
                return;
            }
            const message = error && error.message ? error.message : 'No se pudo cargar el equipo.';
            drawer.setTitle('Equipo');
            drawer.body.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('alert')}</span>
                    <p class="empty-title">No se pudo cargar el equipo</p>
                    <p class="empty-text">${escapeHtml(message)}</p>
                    <button type="button" class="btn btn-secondary" data-drawer-action="retry">${icon('refresh', 'icon icon-sm')}<span>Reintentar</span></button>
                </div>`;
        }
    }

    /* ------------------------------------------------------------------ */
    /* Eventos de la página                                                */
    /* ------------------------------------------------------------------ */

    const handleSearch = debounce(() => {
        const value = searchInput ? searchInput.value.trim() : '';
        if (value === state.q) {
            return;
        }
        state.q = value;
        state.page = 1;
        load();
    }, 300);

    searchInput?.addEventListener('input', handleSearch);
    searchInput?.addEventListener('search', handleSearch);

    statusButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = btn.dataset.status;
            if (!next || next === state.status) {
                return;
            }
            state.status = next;
            state.page = 1;
            syncStatusButtons();
            load();
        });
    });

    refreshBtn?.addEventListener('click', () => {
        load({ background: true });
    });

    importAbBtn?.addEventListener('click', importDevicesToAddressBook);

    tableWrap.addEventListener('click', (event) => {
        const actionBtn = event.target.closest('[data-action]');
        if (actionBtn) {
            const action = actionBtn.dataset.action;
            if (action === 'open-device') {
                openDevice(Number(actionBtn.dataset.id));
            } else if (action === 'copy-id') {
                const value = actionBtn.dataset.id || '';
                if (value) {
                    copyText(value, 'ID copiado');
                }
            } else if (action === 'delete-device-row') {
                deleteDevice(Number(actionBtn.dataset.id), actionBtn.dataset.name || 'este equipo');
            } else if (action === 'clear-filters') {
                clearFilters();
            } else if (action === 'retry') {
                load();
            }
            return;
        }
        const row = event.target.closest('tr[data-device-id]');
        if (row) {
            openDevice(Number(row.dataset.deviceId));
        }
    });

    tableWrap.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        if (event.target !== event.target.closest('tr[data-device-id]')) {
            return;
        }
        const row = event.target.closest('tr[data-device-id]');
        if (!row) {
            return;
        }
        event.preventDefault();
        openDevice(Number(row.dataset.deviceId));
    });

    paginationEl.addEventListener('click', (event) => {
        const next = resolvePageClick(event, state.page, state.pages);
        if (next === null) {
            return;
        }
        state.page = next;
        load();
    });

    /* ------------------------------------------------------------------ */
    /* Arranque                                                            */
    /* ------------------------------------------------------------------ */

    syncStatusButtons();
    load();

    // Revalida el estado online/offline sin recargar la página (pestaña visible).
    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            load({ background: true });
        }
    }, 30000);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            load({ background: true });
        }
    });
}
