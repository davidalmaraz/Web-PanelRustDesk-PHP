// pages/addressbook.js — gestor de etiquetas y equipos de la libreta.

import { api, normalizeList } from '../api.js';
import {
    escapeHtml,
    icon,
    toast,
    confirmDialog,
    openModal,
    paginationHtml,
    resolvePageClick,
    debounce,
    argbToHex,
    hexToArgb,
    DEFAULT_TAG_COLOR,
    hydrateTagStyles,
    tagChipsHtml,
    normalizePeerTags,
} from '../ui.js';

const PER_PAGE = 25;

export function init() {
    const root = document.getElementById('addressbook-root');
    if (!root) {
        return;
    }

    const tagsList = document.getElementById('tags-list');
    const tagForm = document.getElementById('tag-add-form');
    const tagNameInput = document.getElementById('tag-name');
    const tagColorInput = document.getElementById('tag-color');
    const refreshBtn = document.getElementById('ab-refresh');
    const importBtn = document.getElementById('ab-import');
    const searchInput = document.getElementById('peers-q');
    const peersTableWrap = document.getElementById('peers-table-wrap');
    const peersPagination = document.getElementById('peers-pagination');

    let tags = [];
    let colorMap = {};
    const peerState = {
        q: '',
        page: 1,
        pages: 1,
        total: 0,
        items: [],
        seq: 0,
    };

    const initialParams = new URLSearchParams(window.location.search);
    peerState.q = initialParams.get('q') || '';
    if (searchInput) {
        searchInput.value = peerState.q;
    }

    /* ------------------------------------------------------------------ */
    /* Etiquetas                                                           */
    /* ------------------------------------------------------------------ */

    function renderTagsError(message) {
        tagsList.innerHTML = `
            <div class="empty empty-sm">
                <span class="empty-icon">${icon('alert')}</span>
                <p class="empty-title">No se pudieron cargar las etiquetas</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary btn-sm" data-tags-action="retry">${icon('refresh', 'icon icon-sm')}<span>Reintentar</span></button>
            </div>`;
    }

    function renderTagsLoading() {
        tagsList.innerHTML = `
            <div class="tag-row" aria-hidden="true">
                <span class="skeleton skeleton-circle"></span>
                <span class="skeleton skeleton-text"></span>
                <span class="skeleton skeleton-text skeleton-text-sm"></span>
            </div>`;
    }

    function renderTags() {
        if (!tags.length) {
            tagsList.innerHTML = `
                <div class="empty empty-sm">
                    <span class="empty-icon">${icon('tag')}</span>
                    <p class="empty-title">Sin etiquetas</p>
                    <p class="empty-text">Crea etiquetas con color para clasificar los equipos de tu libreta.</p>
                </div>`;
            return;
        }

        const rows = tags.map((tag) => {
            const id = escapeHtml(String(tag.id ?? ''));
            const name = escapeHtml(tag.name || '');
            const hex = escapeHtml(argbToHex(tag.color));
            return `<li class="tag-row" data-tag-id="${id}" data-tag-color="${hex}">
                <span class="tag-swatch" aria-hidden="true"></span>
                <label class="sr-only" for="tag-name-${id}">Nombre de la etiqueta</label>
                <input class="input input-sm tag-name-input" id="tag-name-${id}" type="text" maxlength="64" value="${name}" data-tag-field="name">
                <label class="sr-only" for="tag-color-${id}">Color de la etiqueta</label>
                <input class="tag-color-input" id="tag-color-${id}" type="color" value="${hex}" data-tag-field="color" aria-label="Color de la etiqueta ${name}">
                <button type="button" class="btn btn-secondary btn-sm" data-tag-action="save">${icon('check', 'icon icon-sm')}<span>Guardar</span></button>
                <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-tag-action="delete" aria-label="Eliminar etiqueta ${name}" title="Eliminar">${icon('trash', 'icon icon-sm')}</button>
            </li>`;
        }).join('');

        tagsList.innerHTML = `<ul class="tag-list">${rows}</ul>`;
        hydrateTagStyles(tagsList);
    }

    async function loadTags({ showSkeleton = false } = {}) {
        if (showSkeleton) {
            renderTagsLoading();
        }
        try {
            const response = await api.get('panel/api/tags');
            const list = Array.isArray(response)
                ? response
                : response && Array.isArray(response.data) ? response.data : [];
            tags = list.filter((tag) => tag && typeof tag === 'object');
            colorMap = {};
            tags.forEach((tag) => {
                if (tag.name) {
                    colorMap[tag.name] = argbToHex(tag.color);
                }
            });
            renderTags();
        } catch (error) {
            renderTagsError(error && error.message ? error.message : 'Error desconocido.');
            throw error;
        }
    }

    async function saveTag(row) {
        const id = row.dataset.tagId;
        const nameInput = row.querySelector('[data-tag-field="name"]');
        const colorInputEl = row.querySelector('[data-tag-field="color"]');
        const name = nameInput ? nameInput.value.trim() : '';
        if (!name) {
            toast('El nombre de la etiqueta no puede estar vacío', 'warning');
            if (nameInput) {
                nameInput.focus();
            }
            return;
        }
        const color = hexToArgb(colorInputEl ? colorInputEl.value : argbToHex(DEFAULT_TAG_COLOR));
        const saveButton = row.querySelector('[data-tag-action="save"]');
        if (saveButton) {
            saveButton.disabled = true;
        }
        try {
            await api.put(`panel/api/tags/${encodeURIComponent(id)}`, { name, color });
            toast('Etiqueta actualizada', 'success');
            await loadTags().catch(() => {});
            loadPeers({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo actualizar la etiqueta', 'error');
            if (saveButton && saveButton.isConnected) {
                saveButton.disabled = false;
            }
        }
    }

    async function deleteTag(id, name) {
        const confirmed = await confirmDialog({
            title: 'Eliminar etiqueta',
            message: `¿Eliminar la etiqueta «${name}»? También se quitará de los equipos de la libreta.`,
            confirmText: 'Eliminar',
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/tags/${encodeURIComponent(id)}`);
            toast('Etiqueta eliminada', 'success');
            await loadTags().catch(() => {});
            loadPeers({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo eliminar la etiqueta', 'error');
        }
    }

    tagsList.addEventListener('click', (event) => {
        const button = event.target.closest('[data-tag-action], [data-tags-action]');
        if (!button) {
            return;
        }
        if (button.dataset.tagsAction === 'retry') {
            loadTags({ showSkeleton: true }).catch(() => {});
            return;
        }
        const row = button.closest('.tag-row');
        if (!row) {
            return;
        }
        const action = button.dataset.tagAction;
        if (action === 'save') {
            saveTag(row);
        } else if (action === 'delete') {
            const tag = tags.find((item) => String(item.id) === row.dataset.tagId);
            deleteTag(row.dataset.tagId, tag && tag.name ? tag.name : 'Sin nombre');
        }
    });

    tagsList.addEventListener('input', (event) => {
        const target = event.target;
        if (target && target.matches && target.matches('[data-tag-field="color"]')) {
            const row = target.closest('.tag-row');
            if (row) {
                row.style.setProperty('--chip-color', target.value);
            }
        }
    });

    tagForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const name = tagNameInput ? tagNameInput.value.trim() : '';
        const hex = tagColorInput && tagColorInput.value ? tagColorInput.value : argbToHex(DEFAULT_TAG_COLOR);
        if (!name) {
            toast('Escribe un nombre para la etiqueta', 'warning');
            if (tagNameInput) {
                tagNameInput.focus();
            }
            return;
        }
        const submit = tagForm.querySelector('[type="submit"]');
        if (submit) {
            submit.disabled = true;
        }
        try {
            await api.post('panel/api/tags', { name, color: hexToArgb(hex) });
            toast('Etiqueta creada', 'success');
            tagForm.reset();
            if (tagColorInput) {
                tagColorInput.value = argbToHex(DEFAULT_TAG_COLOR);
            }
            await loadTags().catch(() => {});
            loadPeers({ background: true });
            if (tagNameInput) {
                tagNameInput.focus();
            }
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo crear la etiqueta', 'error');
        } finally {
            if (submit) {
                submit.disabled = false;
            }
        }
    });

    loadTags({ showSkeleton: true }).catch(() => {});

    /* ------------------------------------------------------------------ */
    /* Equipos de la libreta                                               */
    /* ------------------------------------------------------------------ */

    function peersSkeleton() {
        const rows = Array.from({ length: 5 }, () => `
            <tr class="skeleton-row" aria-hidden="true">
                <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
            </tr>`).join('');
        peersTableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Alias</th>
                        <th scope="col">ID</th>
                        <th scope="col">Hostname</th>
                        <th scope="col">Plataforma</th>
                        <th scope="col">Etiquetas</th>
                        <th scope="col">Nota</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
        peersPagination.innerHTML = '';
    }

    function renderPeersError(message) {
        peersTableWrap.innerHTML = `
            <div class="empty">
                <span class="empty-icon">${icon('alert')}</span>
                <p class="empty-title">No se pudo cargar la libreta</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary" data-peer-action="retry">${icon('refresh', 'icon icon-sm')}<span>Reintentar</span></button>
            </div>`;
        peersPagination.innerHTML = '';
    }

    function renderPeersEmpty() {
        if (peerState.q) {
            peersTableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('search')}</span>
                    <p class="empty-title">Sin resultados</p>
                    <p class="empty-text">Ningún equipo de la libreta coincide con «${escapeHtml(peerState.q)}».</p>
                    <button type="button" class="btn btn-secondary" data-peer-action="clear-search">Limpiar búsqueda</button>
                </div>`;
        } else {
            peersTableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('addressbook')}</span>
                    <p class="empty-title">La libreta está vacía</p>
                    <p class="empty-text">Inicia sesión en el cliente RustDesk con tu cuenta del panel y pulsa «Importar equipos» para traer los equipos ya registrados. Los cambios se sincronizan en el próximo ciclo del cliente.</p>
                </div>`;
        }
        peersPagination.innerHTML = '';
    }

    function renderPeers() {
        if (!peerState.items.length) {
            renderPeersEmpty();
            return;
        }

        const rows = peerState.items.map((peer) => {
            const id = escapeHtml(String(peer.id ?? ''));
            const name = peer.alias || 'Sin alias';
            const nameAttr = escapeHtml(name);
            const username = peer.username ? `@${peer.username}` : '';
            const tagsHtml = tagChipsHtml(normalizePeerTags(peer.tags), colorMap);
            const note = peer.note || '';
            const noteCell = note
                ? `<span class="cell-note" title="${escapeHtml(note)}">${escapeHtml(note)}</span>`
                : '<span class="text-muted">—</span>';
            return `<tr data-peer-id="${id}">
                <td>
                    <div class="cell-main">${escapeHtml(name)}</div>
                    ${username ? `<div class="cell-sub">${escapeHtml(username)}</div>` : ''}
                </td>
                <td><span class="mono">${escapeHtml(peer.peer_id || '—')}</span></td>
                <td>${escapeHtml(peer.hostname || '—')}</td>
                <td>${escapeHtml(peer.platform || '—')}</td>
                <td>${tagsHtml}</td>
                <td>${noteCell}</td>
                <td class="cell-actions">
                    <button type="button" class="icon-btn icon-btn-sm" data-peer-action="edit" data-peer-id="${id}" aria-label="Editar ${nameAttr}" title="Editar">${icon('edit', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-peer-action="delete" data-peer-id="${id}" data-name="${nameAttr}" aria-label="Eliminar ${nameAttr}" title="Eliminar">${icon('trash', 'icon icon-sm')}</button>
                </td>
            </tr>`;
        }).join('');

        peersTableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Alias</th>
                        <th scope="col">ID</th>
                        <th scope="col">Hostname</th>
                        <th scope="col">Plataforma</th>
                        <th scope="col">Etiquetas</th>
                        <th scope="col">Nota</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
        hydrateTagStyles(peersTableWrap);
        peersPagination.innerHTML = paginationHtml(peerState.page, peerState.pages, peerState.total);
    }

    function syncUrl() {
        const params = new URLSearchParams();
        if (peerState.q) {
            params.set('q', peerState.q);
        }
        if (peerState.page > 1) {
            params.set('page', String(peerState.page));
        }
        const query = params.toString();
        window.history.replaceState(null, '', query ? `${window.location.pathname}?${query}` : window.location.pathname);
    }

    async function loadPeers({ background = false } = {}) {
        const seq = ++peerState.seq;
        syncUrl();
        if (!background) {
            peersSkeleton();
        }
        try {
            const response = await api.get('panel/api/peers', {
                query: {
                    q: peerState.q,
                    page: peerState.page,
                    per_page: PER_PAGE,
                },
            });
            if (seq !== peerState.seq) {
                return;
            }
            const list = normalizeList(response, peerState.page, PER_PAGE);
            peerState.items = list.items;
            peerState.total = list.total;
            peerState.page = list.page;
            peerState.pages = list.pages;
            renderPeers();
        } catch (error) {
            if (seq !== peerState.seq) {
                return;
            }
            const message = error && error.message ? error.message : 'Error desconocido.';
            if (background) {
                toast(message, 'error');
            } else {
                renderPeersError(message);
            }
        }
    }

    function openPeerModal(peer) {
        const selectedTags = normalizePeerTags(peer.tags);
        const tagOptions = tags.length
            ? tags.map((tag) => {
                const name = tag.name || '';
                const checked = selectedTags.includes(name) ? ' checked' : '';
                return `<label class="checkbox-item">
                    <input type="checkbox" name="peer_tags" value="${escapeHtml(name)}"${checked}>
                    <span class="chip" data-tag-color="${escapeHtml(argbToHex(tag.color))}"><span class="chip-dot" aria-hidden="true"></span>${escapeHtml(name)}</span>
                </label>`;
            }).join('')
            : '<p class="hint">Todavía no hay etiquetas. Crea una en el gestor de etiquetas para poder asignarla.</p>';

        openModal({
            title: 'Editar equipo de la libreta',
            size: 'md',
            body: `<form id="peer-edit-form" class="form-stack">
                <div class="field">
                    <label for="peer-alias">Alias</label>
                    <input class="input" id="peer-alias" name="alias" type="text" maxlength="190" value="${escapeHtml(peer.alias || '')}" data-autofocus>
                </div>
                <div class="field">
                    <span class="label-like">Etiquetas</span>
                    <div class="checkbox-grid" role="group" aria-label="Etiquetas del equipo">${tagOptions}</div>
                </div>
                <div class="field">
                    <label for="peer-note">Nota</label>
                    <textarea class="textarea" id="peer-note" name="note" rows="3" maxlength="1000">${escapeHtml(peer.note || '')}</textarea>
                </div>
                <div class="modal-inline-actions">
                    <button type="button" class="btn btn-secondary" data-modal-cancel>Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>`,
            onMount(el, close) {
                hydrateTagStyles(el);
                el.querySelector('[data-modal-cancel]')?.addEventListener('click', () => close('cancel'));
                const form = el.querySelector('#peer-edit-form');
                form?.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const data = new FormData(form);
                    const checkedTags = Array.from(form.querySelectorAll('input[name="peer_tags"]:checked'))
                        .map((input) => input.value);
                    const payload = {
                        alias: String(data.get('alias') || '').trim(),
                        note: String(data.get('note') || ''),
                        tags: checkedTags,
                    };
                    const submit = form.querySelector('[type="submit"]');
                    if (submit) {
                        submit.disabled = true;
                    }
                    try {
                        await api.put(`panel/api/peers/${encodeURIComponent(peer.id)}`, payload);
                        toast('Equipo de la libreta actualizado', 'success');
                        close('saved');
                        loadPeers({ background: true });
                    } catch (error) {
                        toast(error && error.message ? error.message : 'No se pudo actualizar el equipo', 'error');
                        if (submit) {
                            submit.disabled = false;
                        }
                    }
                });
            },
        });
    }

    async function deletePeer(id, name) {
        const confirmed = await confirmDialog({
            title: 'Eliminar equipo de la libreta',
            message: `¿Eliminar «${name}» de la libreta? También se quitará del cliente en la próxima sincronización.`,
            confirmText: 'Eliminar',
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/peers/${encodeURIComponent(id)}`);
            toast('Equipo eliminado de la libreta', 'success');
            loadPeers({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo eliminar el equipo', 'error');
        }
    }

    peersTableWrap.addEventListener('click', (event) => {
        const button = event.target.closest('[data-peer-action]');
        if (!button) {
            return;
        }
        const action = button.dataset.peerAction;
        if (action === 'retry') {
            loadPeers();
        } else if (action === 'clear-search') {
            peerState.q = '';
            peerState.page = 1;
            if (searchInput) {
                searchInput.value = '';
            }
            loadPeers();
        } else if (action === 'edit') {
            const peer = peerState.items.find((item) => String(item.id) === button.dataset.peerId);
            if (peer) {
                openPeerModal(peer);
            }
        } else if (action === 'delete') {
            deletePeer(button.dataset.peerId, button.dataset.name || 'este equipo');
        }
    });

    peersPagination.addEventListener('click', (event) => {
        const next = resolvePageClick(event, peerState.page, peerState.pages);
        if (next === null) {
            return;
        }
        peerState.page = next;
        loadPeers();
    });

    const handlePeerSearch = debounce(() => {
        const value = searchInput ? searchInput.value.trim() : '';
        if (value === peerState.q) {
            return;
        }
        peerState.q = value;
        peerState.page = 1;
        loadPeers();
    }, 300);

    searchInput?.addEventListener('input', handlePeerSearch);
    searchInput?.addEventListener('search', handlePeerSearch);

    refreshBtn?.addEventListener('click', async () => {
        refreshBtn.disabled = true;
        await Promise.allSettled([loadTags(), loadPeers()]);
        refreshBtn.disabled = false;
    });

    importBtn?.addEventListener('click', async () => {
        importBtn.disabled = true;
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
            await Promise.allSettled([loadTags(), loadPeers()]);
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudieron importar los equipos', 'error');
        } finally {
            importBtn.disabled = false;
        }
    });

    loadPeers();
}
