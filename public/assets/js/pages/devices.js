// pages/devices.js — listado filtrable/paginado y drawer de detalle con baúl.

import { api, normalizeList, url } from '../api.js';
import { t } from '../i18n.js';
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
            ? `<span class="badge badge-success"><span class="badge-dot"></span>${escapeHtml(t('common_online'))}</span>`
            : `<span class="badge badge-neutral"><span class="badge-dot"></span>${escapeHtml(t('common_offline'))}</span>`;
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
                        <th scope="col">${escapeHtml(t('common_device'))}</th>
                        <th scope="col">${escapeHtml(t('common_id'))}</th>
                        <th scope="col">${escapeHtml(t('common_hostname'))}</th>
                        <th scope="col">${escapeHtml(t('common_os'))}</th>
                        <th scope="col">${escapeHtml(t('common_last_seen'))}</th>
                        <th scope="col">${escapeHtml(t('common_status'))}</th>
                        <th scope="col"><span class="sr-only">${escapeHtml(t('common_actions'))}</span></th>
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
                <p class="empty-title">${escapeHtml(t('dev_error_title'))}</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary" data-action="retry">${icon('refresh', 'icon icon-sm')}<span>${escapeHtml(t('common_retry'))}</span></button>
            </div>`;
        paginationEl.innerHTML = '';
    }

    function renderEmpty() {
        const filtered = Boolean(state.q) || state.status !== 'all';
        if (filtered) {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('search')}</span>
                    <p class="empty-title">${escapeHtml(t('common_no_results'))}</p>
                    <p class="empty-text">${escapeHtml(t('dev_empty_filtered_text'))}</p>
                    <button type="button" class="btn btn-secondary" data-action="clear-filters">${escapeHtml(t('dev_clear_filters'))}</button>
                </div>`;
        } else {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('devices')}</span>
                    <p class="empty-title">${escapeHtml(t('dev_empty_title'))}</p>
                    <p class="empty-text">${escapeHtml(t('dev_empty_text'))}</p>
                    <a class="btn btn-secondary" href="${escapeHtml(url('panel'))}">${escapeHtml(t('dev_view_guide'))}</a>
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
            const name = device.alias || device.hostname || device.rustdesk_id || t('dev_unnamed_alias');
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
                ? `<span class="cred-count" title="${escapeHtml(t(credentials === 1 ? 'dev_cred_count_one' : 'dev_cred_count_other', { n: credentials }))}">${icon('key', 'icon icon-xs')}${escapeHtml(String(credentials))}</span>`
                : '';
            return `<tr class="row-clickable" data-device-id="${escapeHtml(String(id))}" tabindex="0" aria-label="${escapeHtml(t('dev_row_open_aria', { name }))}">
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
                    <button type="button" class="icon-btn icon-btn-sm" data-action="open-device" data-id="${escapeHtml(String(id))}" aria-label="${escapeHtml(t('dev_view_details_aria', { name }))}" title="${escapeHtml(t('common_details'))}">${icon('eye', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm" data-action="copy-id" data-id="${escapeHtml(device.rustdesk_id || '')}" aria-label="${escapeHtml(t('dev_copy_id_aria', { name }))}" title="${escapeHtml(t('dev_copy_id_title'))}">${icon('copy', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-action="delete-device-row" data-id="${escapeHtml(String(id))}" data-name="${nameAttr}" aria-label="${escapeHtml(t('common_delete_named', { name }))}" title="${escapeHtml(t('common_delete'))}">${icon('trash', 'icon icon-sm')}</button>
                </td>
            </tr>`;
        }).join('');

        tableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">${escapeHtml(t('common_device'))}</th>
                        <th scope="col">${escapeHtml(t('common_id'))}</th>
                        <th scope="col">${escapeHtml(t('common_hostname'))}</th>
                        <th scope="col">${escapeHtml(t('common_os'))}</th>
                        <th scope="col">${escapeHtml(t('common_last_seen'))}</th>
                        <th scope="col">${escapeHtml(t('common_status'))}</th>
                        <th scope="col"><span class="sr-only">${escapeHtml(t('common_actions'))}</span></th>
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
            const message = error && error.message ? error.message : t('err_unknown');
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
        const name = device.alias || device.hostname || device.rustdesk_id || t('common_device');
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
                    <p class="empty-title">${escapeHtml(t('dev_creds_empty_title'))}</p>
                    <p class="empty-text">${escapeHtml(t('dev_creds_empty_text'))}</p>
                </div>`;
            return;
        }

        list.innerHTML = drawerCreds.map((cred) => {
            const id = String(cred.id ?? '');
            const idAttr = escapeHtml(id);
            const label = cred.label || t('dev_cred_no_label');
            const labelAttr = escapeHtml(label);
            return `<article class="cred-item" data-cred-id="${idAttr}">
                <div class="cred-info">
                    <p class="cred-label">${escapeHtml(label)}</p>
                    <p class="cred-meta">${escapeHtml(t('dev_cred_created', { date: formatDateTime(cred.created_at) }))}</p>
                    <p class="cred-secret-wrap"><code class="cred-secret mono" data-cred-secret hidden></code></p>
                </div>
                <div class="cred-actions">
                    <button type="button" class="btn btn-secondary btn-sm" data-drawer-action="reveal-cred" data-cred-id="${idAttr}" aria-pressed="false">
                        ${icon('eye', 'icon icon-sm')}
                        <span>${escapeHtml(t('dev_cred_reveal'))}</span>
                    </button>
                    <button type="button" class="icon-btn icon-btn-sm" data-drawer-action="copy-cred" data-cred-id="${idAttr}" aria-label="${escapeHtml(t('dev_cred_copy_aria', { label }))}" title="${escapeHtml(t('common_copy'))}">${icon('copy', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-drawer-action="delete-cred" data-cred-id="${idAttr}" aria-label="${escapeHtml(t('dev_cred_delete_aria', { label }))}" title="${escapeHtml(t('common_delete'))}">${icon('trash', 'icon icon-sm')}</button>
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
                    <h3>${escapeHtml(t('dev_info_title'))}</h3>
                    ${d.online ? onlineBadge(true) : onlineBadge(false)}
                </div>
                <dl class="facts">
                    <div class="fact">
                        <dt>${escapeHtml(t('dev_rustdesk_id'))}</dt>
                        <dd class="fact-inline">
                            <span class="mono">${escapeHtml(d.rustdesk_id || '—')}</span>
                            <button type="button" class="icon-btn icon-btn-sm" data-drawer-action="copy-id" aria-label="${escapeHtml(t('dev_copy_rustdesk_id_aria'))}" title="${escapeHtml(t('dev_copy_id_title'))}">${icon('copy', 'icon icon-sm')}</button>
                            <button type="button" class="icon-btn icon-btn-sm" data-drawer-action="add-to-ab" aria-label="${escapeHtml(t('dev_add_to_ab_aria'))}" title="${escapeHtml(t('dev_add_to_ab_aria'))}">${icon('addressbook', 'icon icon-sm')}</button>
                        </dd>
                    </div>
                    <div class="fact"><dt>${escapeHtml(t('common_alias'))}</dt><dd>${escapeHtml(d.alias || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_client'))}</dt><dd>${escapeHtml(d.client_name || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('common_hostname'))}</dt><dd>${escapeHtml(d.hostname || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_system_user'))}</dt><dd>${escapeHtml(d.username || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_os'))}</dt><dd>${escapeHtml(d.os || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_cpu'))}</dt><dd>${escapeHtml(d.cpu || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_memory'))}</dt><dd>${escapeHtml(formatBytes(d.memory))}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_rustdesk_version'))}</dt><dd>${escapeHtml(d.version || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_last_ip'))}</dt><dd class="mono">${escapeHtml(d.last_ip || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_first_seen'))}</dt><dd>${escapeHtml(formatDateTime(d.first_seen_at))}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_last_heartbeat'))}</dt><dd title="${escapeHtml(formatDateTime(d.last_seen_at))}">${escapeHtml(formatRelative(d.last_seen_at))}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('dev_panel_user'))}</dt><dd>${escapeHtml(panelUser || '—')}</dd></div>
                    <div class="fact"><dt>${escapeHtml(t('common_uuid'))}</dt><dd class="mono">${escapeHtml(d.uuid || '—')}</dd></div>
                    ${d.notes ? `<div class="fact fact-wide"><dt>${escapeHtml(t('dev_notes'))}</dt><dd class="pre-wrap">${escapeHtml(d.notes)}</dd></div>` : ''}
                </dl>
            </section>

            <section class="drawer-section">
                <h3>${escapeHtml(t('dev_edit_title'))}</h3>
                <form id="device-edit-form" class="form-stack">
                    <div class="field">
                        <label for="device-alias">${escapeHtml(t('common_alias'))}</label>
                        <input class="input" id="device-alias" name="alias" type="text" maxlength="190" value="${escapeHtml(d.alias || '')}">
                    </div>
                    <div class="field">
                        <label for="device-client">${escapeHtml(t('dev_client'))}</label>
                        <input class="input" id="device-client" name="client_name" type="text" maxlength="190" value="${escapeHtml(d.client_name || '')}">
                        <p class="hint">${escapeHtml(t('dev_client_hint'))}</p>
                    </div>
                    <div class="field">
                        <label for="device-notes">${escapeHtml(t('dev_notes'))}</label>
                        <textarea class="textarea" id="device-notes" name="notes" rows="3">${notesValue}</textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            ${icon('check', 'icon icon-sm')}
                            <span>${escapeHtml(t('common_save'))}</span>
                        </button>
                    </div>
                </form>
            </section>

            <section class="drawer-section">
                <div class="drawer-section-head">
                    <h3>${escapeHtml(t('dev_vault_title'))}</h3>
                    <button type="button" class="btn btn-secondary btn-sm" data-drawer-action="toggle-cred-form" aria-expanded="false" aria-controls="cred-add-form">
                        ${icon('plus', 'icon icon-sm')}
                        <span>${escapeHtml(t('common_add'))}</span>
                    </button>
                </div>
                <form id="cred-add-form" class="form-stack cred-form" hidden>
                    <div class="field">
                        <label for="cred-label">${escapeHtml(t('dev_cred_label'))}</label>
                        <input class="input" id="cred-label" name="label" type="text" required maxlength="128" placeholder="${escapeHtml(t('dev_cred_label_placeholder'))}" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="cred-secret">${escapeHtml(t('dev_cred_secret_label'))}</label>
                        <div class="password-field">
                            <input class="input" id="cred-secret" name="secret" type="password" required autocomplete="new-password" placeholder="${escapeHtml(t('dev_cred_secret_placeholder'))}">
                            <button type="button" class="icon-btn password-toggle" data-drawer-action="toggle-secret" aria-label="${escapeHtml(t('dev_show_secret'))}" aria-pressed="false">
                                ${icon('eye', 'icon icon-eye')}
                                ${icon('eye-off', 'icon icon-eye-off')}
                            </button>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">${escapeHtml(t('dev_cred_save'))}</button>
                        <button type="button" class="btn btn-ghost btn-sm" data-drawer-action="toggle-cred-form">${escapeHtml(t('common_cancel'))}</button>
                    </div>
                </form>
                <div id="cred-list" class="cred-list"></div>
            </section>

            <section class="drawer-section drawer-danger-zone">
                <h3>${escapeHtml(t('dev_danger_zone'))}</h3>
                <p class="hint">${escapeHtml(t('dev_danger_hint'))}</p>
                <div>
                    <button type="button" class="btn btn-danger btn-sm" data-drawer-action="delete-device">
                        ${icon('trash', 'icon icon-sm')}
                        <span>${escapeHtml(t('dev_delete'))}</span>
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
                label.textContent = visible ? t('dev_cred_hide') : t('dev_cred_reveal');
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
            code.textContent = secret || t('dev_cred_empty_value');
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
            toast(error && error.message ? error.message : t('dev_err_reveal'), 'error');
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
                toast(t('dev_cred_empty_toast'), 'warning');
                return;
            }
            copyText(secret, t('toast_secret_copied'));
        } catch (error) {
            toast(error && error.message ? error.message : t('dev_err_fetch_secret'), 'error');
        }
    }

    async function handleDeleteCred(credId) {
        const cred = drawerCreds.find((item) => String(item.id) === String(credId));
        const label = cred && cred.label ? cred.label : t('dev_cred_no_label');
        const confirmed = await confirmDialog({
            title: t('dev_cred_delete_title'),
            message: t('dev_cred_delete_message', { label }),
            confirmText: t('common_delete'),
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/credentials/${encodeURIComponent(credId)}`);
            toast(t('toast_cred_deleted'), 'success');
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
            toast(error && error.message ? error.message : t('dev_err_delete_cred'), 'error');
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
            toast(t('toast_device_updated'), 'success');
            if (drawer) {
                drawerDevice = updated && typeof updated === 'object'
                    ? { ...previous, ...payload, ...updated }
                    : { ...previous, ...payload };
                renderDrawerBody();
            }
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : t('dev_err_save'), 'error');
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
            toast(t('dev_err_label_secret'), 'warning');
            return;
        }
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
            submit.disabled = true;
        }
        try {
            await api.post(`panel/api/devices/${encodeURIComponent(drawerDevice.id)}/credentials`, { label, secret });
            toast(t('toast_cred_saved'), 'success');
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
            toast(error && error.message ? error.message : t('dev_err_save_cred'), 'error');
            if (submit && submit.isConnected) {
                submit.disabled = false;
            }
        }
    }

    async function deleteDevice(id, name, afterDelete) {
        const confirmed = await confirmDialog({
            title: t('dev_delete_title'),
            message: t('dev_delete_message', { name }),
            confirmText: t('dev_delete'),
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/devices/${encodeURIComponent(id)}`);
            toast(t('toast_device_deleted'), 'success');
            if (typeof afterDelete === 'function') {
                afterDelete();
            }
            load();
        } catch (error) {
            toast(error && error.message ? error.message : t('dev_err_delete'), 'error');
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
        button.setAttribute('aria-label', show ? t('dev_hide_secret') : t('dev_show_secret'));
    }

    async function addDeviceToAddressBook(device) {
        if (!device || !device.id) {
            return;
        }
        try {
            const result = await api.post(`panel/api/devices/${encodeURIComponent(device.id)}/addressbook`);
            const created = Boolean(result && result.created);
            toast(created ? t('toast_ab_added') : t('toast_ab_exists'), created ? 'success' : 'info');
        } catch (error) {
            toast(error && error.message ? error.message : t('dev_err_ab_add'), 'error');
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
                toast(t(added === 1 ? 'toast_import_added_one' : 'toast_import_added_other', { count: added }), 'success');
            } else if (existing > 0) {
                toast(t('toast_import_existing'), 'info');
            } else {
                toast(t('toast_import_none'), 'info');
            }
        } catch (error) {
            toast(error && error.message ? error.message : t('dev_err_import'), 'error');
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
                    copyText(drawerDevice.rustdesk_id, t('toast_id_copied'));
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
                    const name = drawerDevice.alias || drawerDevice.hostname || drawerDevice.rustdesk_id || t('dev_this_device');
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
            title: t('common_device'),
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
                throw new Error(t('dev_err_not_found'));
            }
            drawerDevice = device;
            drawerCreds = normalizeCreds(creds);
            renderDrawerBody();
        } catch (error) {
            if (seq !== drawerSeq || !drawer) {
                return;
            }
            const message = error && error.message ? error.message : t('dev_err_load');
            drawer.setTitle(t('common_device'));
            drawer.body.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('alert')}</span>
                    <p class="empty-title">${escapeHtml(t('dev_load_error_title'))}</p>
                    <p class="empty-text">${escapeHtml(message)}</p>
                    <button type="button" class="btn btn-secondary" data-drawer-action="retry">${icon('refresh', 'icon icon-sm')}<span>${escapeHtml(t('common_retry'))}</span></button>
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
                    copyText(value, t('toast_id_copied'));
                }
            } else if (action === 'delete-device-row') {
                deleteDevice(Number(actionBtn.dataset.id), actionBtn.dataset.name || t('dev_this_device'));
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
