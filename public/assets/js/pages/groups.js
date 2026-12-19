// pages/groups.js — grupos de equipos: CRUD, asignación de equipos y compartición.

import { api, normalizeList } from '../api.js';
import { t, currentLocale } from '../i18n.js';
import {
    escapeHtml,
    icon,
    toast,
    confirmDialog,
    openModal,
    openDrawer,
    tagChipsHtml,
    hydrateTagStyles,
} from '../ui.js';

const RULE_ORDER = [1, 2, 3];
const RULE_LABEL_KEYS = {
    1: 'grp_rule_read',
    2: 'grp_rule_write',
    3: 'grp_rule_full',
};

function normalizeRule(value) {
    const rule = Number(value);
    return RULE_ORDER.includes(rule) ? rule : 1;
}

function ruleLabel(value) {
    return t(RULE_LABEL_KEYS[normalizeRule(value)]);
}

function ruleOptionsHtml(selected) {
    const current = normalizeRule(selected);
    return RULE_ORDER.map((rule) => `<option value="${rule}"${rule === current ? ' selected' : ''}>${escapeHtml(ruleLabel(rule))}</option>`).join('');
}

function canManage(group) {
    if (!group || typeof group !== 'object') {
        return false;
    }
    const value = group.can_manage;
    if (value === true) {
        return true;
    }
    if (value === undefined || value === null || value === false) {
        return false;
    }
    return Number(value) === 1;
}

function countOf(value) {
    const num = Number(value);
    return Number.isFinite(num) && num > 0 ? num : 0;
}

function isObject(value) {
    return Boolean(value) && typeof value === 'object' && !Array.isArray(value);
}

function peerTitle(peer) {
    const alias = String(peer.alias || '').trim();
    if (alias) {
        return alias;
    }
    const hostname = String(peer.hostname || '').trim();
    if (hostname) {
        return hostname;
    }
    return peer.peer_id ? t('grp_peer_title_id', { id: peer.peer_id }) : t('common_device');
}

function peerMeta(peer) {
    const parts = [];
    const hostname = String(peer.hostname || '').trim();
    const platform = String(peer.platform || '').trim();
    const username = String(peer.username || '').trim();
    if (hostname) {
        parts.push(hostname);
    }
    if (platform) {
        parts.push(platform);
    }
    if (username) {
        parts.push(username);
    }
    const peerId = String(peer.peer_id || '').trim();
    if (peerId) {
        parts.push(`ID ${peerId}`);
    }
    return parts.join(' · ');
}

function peerTags(peer) {
    if (!Array.isArray(peer.tags)) {
        return [];
    }
    return peer.tags
        .map((tag) => (typeof tag === 'string' ? tag : tag && tag.name ? String(tag.name) : ''))
        .filter((tag) => tag.trim() !== '');
}

export function init() {
    const root = document.getElementById('groups-root');
    if (!root) {
        return;
    }

    const tableWrap = document.getElementById('groups-table-wrap');
    const newButton = document.getElementById('groups-new');
    if (!tableWrap) {
        return;
    }

    const isAdmin = document.body.dataset.isAdmin === '1';

    const state = {
        groups: [],
        seq: 0,
    };

    /* ------------------------------------------------------------------ */
    /* Listado principal                                                   */
    /* ------------------------------------------------------------------ */

    function tableHeadHtml() {
        const ownerHead = isAdmin ? `<th scope="col">${escapeHtml(t('grp_col_owner'))}</th>` : '';
        return `<thead>
                <tr>
                    <th scope="col">${escapeHtml(t('common_group'))}</th>
                    <th scope="col">${escapeHtml(t('common_devices'))}</th>
                    <th scope="col">${escapeHtml(t('grp_shared_with'))}</th>
                    ${ownerHead}
                    <th scope="col"><span class="sr-only">${escapeHtml(t('common_actions'))}</span></th>
                </tr>
            </thead>`;
    }

    function skeleton() {
        const ownerCell = isAdmin ? '<td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>' : '';
        const rows = Array.from({ length: 5 }, () => `
            <tr class="skeleton-row" aria-hidden="true">
                <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                ${ownerCell}
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
            </tr>`).join('');
        tableWrap.innerHTML = `<table class="table">${tableHeadHtml()}<tbody>${rows}</tbody></table>`;
    }

    function renderError(message) {
        tableWrap.innerHTML = `
            <div class="empty">
                <span class="empty-icon">${icon('alert')}</span>
                <p class="empty-title">${escapeHtml(t('grp_error_title'))}</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary" data-group-action="retry">${icon('refresh', 'icon icon-sm')}<span>${escapeHtml(t('common_retry'))}</span></button>
            </div>`;
    }

    function render() {
        if (!state.groups.length) {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('groups')}</span>
                    <p class="empty-title">${escapeHtml(t('grp_empty_title'))}</p>
                    <p class="empty-text">${escapeHtml(t('grp_empty_text'))}</p>
                    <button type="button" class="btn btn-primary" data-group-action="new">${icon('plus', 'icon icon-sm')}<span>${escapeHtml(t('grp_new'))}</span></button>
                </div>`;
            return;
        }

        const rows = state.groups.map((group) => {
            const id = escapeHtml(String(group.id ?? ''));
            const name = String(group.name || t('common_no_name'));
            const titleAttr = escapeHtml(name);
            const note = String(group.note || '').trim();
            const owner = isObject(group.owner) && group.owner.username ? String(group.owner.username) : '—';
            const peersCount = countOf(group.peers_count);
            const sharesCount = countOf(group.shares_count);
            const manageable = canManage(group);

            const actions = manageable
                ? `<div class="cell-actions-inner">
                        <button type="button" class="icon-btn icon-btn-sm" data-group-action="manage" data-group-id="${id}" aria-label="${escapeHtml(t('grp_manage_aria', { name }))}" title="${escapeHtml(t('grp_manage_title'))}">${icon('groups', 'icon icon-sm')}</button>
                        <button type="button" class="icon-btn icon-btn-sm" data-group-action="edit" data-group-id="${id}" aria-label="${escapeHtml(t('grp_edit_aria', { name }))}" title="${escapeHtml(t('grp_edit_title'))}">${icon('edit', 'icon icon-sm')}</button>
                        <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-group-action="delete" data-group-id="${id}" aria-label="${escapeHtml(t('grp_delete_aria', { name }))}" title="${escapeHtml(t('grp_delete_title'))}">${icon('trash', 'icon icon-sm')}</button>
                    </div>`
                : '<span class="text-muted">—</span>';

            const ownerCell = isAdmin ? `<td><span class="cell-mono">${escapeHtml(owner)}</span></td>` : '';

            return `<tr>
                <td>
                    <span class="cell-main">${escapeHtml(name)}</span>
                    ${note ? `<span class="cell-sub">${escapeHtml(note)}</span>` : ''}
                </td>
                <td><span class="badge badge-neutral">${icon('devices', 'icon icon-xs')}${escapeHtml(String(peersCount))}</span></td>
                <td><span class="badge badge-accent">${icon('users', 'icon icon-xs')}${escapeHtml(String(sharesCount))}</span></td>
                ${ownerCell}
                <td class="cell-actions">${actions}</td>
            </tr>`;
        }).join('');

        tableWrap.innerHTML = `<table class="table">${tableHeadHtml()}<tbody>${rows}</tbody></table>`;
    }

    async function load({ background = false } = {}) {
        const seq = ++state.seq;
        if (!background) {
            skeleton();
        }
        try {
            const response = await api.get('panel/api/groups');
            if (seq !== state.seq) {
                return;
            }
            state.groups = normalizeList(response).items.filter((group) => isObject(group));
            render();
        } catch (error) {
            if (seq !== state.seq) {
                return;
            }
            const message = error && error.message ? error.message : t('err_unknown');
            if (background) {
                toast(message, 'error');
            } else {
                renderError(message);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Modal crear / editar                                                */
    /* ------------------------------------------------------------------ */

    function openGroupModal(group) {
        const isEdit = Boolean(group && group.id);
        const current = group || { name: '', note: '' };

        openModal({
            title: isEdit ? t('grp_edit_title') : t('grp_new'),
            size: 'md',
            body: `<form id="group-form" class="form-stack">
                <div class="field">
                    <label for="gf-name">${escapeHtml(t('common_name'))}</label>
                    <input class="input" id="gf-name" name="name" type="text" value="${escapeHtml(current.name || '')}" required maxlength="120" autocomplete="off" data-autofocus>
                    <p class="hint">${escapeHtml(t('grp_name_hint'))}</p>
                </div>
                <div class="field">
                    <label for="gf-note">${escapeHtml(t('common_note'))}</label>
                    <input class="input" id="gf-note" name="note" type="text" value="${escapeHtml(current.note || '')}" maxlength="255" autocomplete="off">
                    <p class="hint">${escapeHtml(t('grp_note_hint'))}</p>
                </div>
                <div class="modal-inline-actions">
                    <button type="button" class="btn btn-secondary" data-modal-cancel>${escapeHtml(t('common_cancel'))}</button>
                    <button type="submit" class="btn btn-primary">${escapeHtml(isEdit ? t('common_save') : t('grp_create'))}</button>
                </div>
            </form>`,
            onMount(el, close) {
                el.querySelector('[data-modal-cancel]')?.addEventListener('click', () => close('cancel'));
                const form = el.querySelector('#group-form');
                form?.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const data = new FormData(form);
                    const name = String(data.get('name') || '').trim();
                    const note = String(data.get('note') || '').trim();
                    if (name === '') {
                        toast(t('grp_name_required'), 'warning');
                        form.querySelector('#gf-name')?.focus();
                        return;
                    }
                    const submit = form.querySelector('[type="submit"]');
                    if (submit) {
                        submit.disabled = true;
                    }
                    try {
                        if (isEdit) {
                            await api.put(`panel/api/groups/${encodeURIComponent(current.id)}`, { name, note });
                            toast(t('toast_group_updated'), 'success');
                        } else {
                            await api.post('panel/api/groups', { name, note });
                            toast(t('toast_group_created'), 'success');
                        }
                        close('saved');
                        load({ background: true });
                    } catch (error) {
                        toast(error && error.message ? error.message : t('grp_err_save'), 'error');
                        if (submit) {
                            submit.disabled = false;
                        }
                    }
                });
            },
        });
    }

    async function deleteGroup(group) {
        const name = String(group.name || t('grp_this_group'));
        const confirmed = await confirmDialog({
            title: t('grp_delete_title'),
            message: t('grp_delete_message', { name }),
            confirmText: t('grp_delete_title'),
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/groups/${encodeURIComponent(group.id)}`);
            toast(t('toast_group_deleted'), 'success');
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : t('grp_err_delete'), 'error');
        }
    }

    /* ------------------------------------------------------------------ */
    /* Drawer gestionar grupo                                              */
    /* ------------------------------------------------------------------ */

    let drawer = null;
    let drawerSeq = 0;
    let detailSeq = 0;
    let drawerGroup = null;
    let drawerPeers = [];
    let drawerAvailablePeers = [];
    let drawerShares = [];
    let drawerUsers = [];
    let selectedPeers = new Set();
    let peerQuery = '';
    let activeTab = 'peers';

    function drawerLoadingHtml() {
        return `<div class="drawer-loading" aria-hidden="true">
            <span class="skeleton skeleton-text"></span>
            <span class="skeleton skeleton-block"></span>
            <span class="skeleton skeleton-text"></span>
            <span class="skeleton skeleton-text"></span>
            <span class="skeleton skeleton-block"></span>
        </div>`;
    }

    function peerUniverse() {
        const map = new Map();
        [...drawerPeers, ...drawerAvailablePeers].forEach((peer) => {
            if (!isObject(peer)) {
                return;
            }
            const key = String(peer.id ?? '');
            if (key === '' || map.has(key)) {
                return;
            }
            map.set(key, peer);
        });
        return Array.from(map.values()).sort((a, b) => peerTitle(a).localeCompare(peerTitle(b), currentLocale(), { sensitivity: 'base' }));
    }

    function visiblePeers() {
        const universe = peerUniverse();
        const query = peerQuery.trim().toLowerCase();
        if (query === '') {
            return universe;
        }
        return universe.filter((peer) => {
            const haystack = [
                peer.alias,
                peer.hostname,
                peer.peer_id,
                peer.username,
                peer.platform,
                ...peerTags(peer),
            ]
                .filter((value) => value !== undefined && value !== null)
                .join(' ')
                .toLowerCase();
            return haystack.includes(query);
        });
    }

    function peerCountText() {
        return t('grp_peers_selected', { selected: selectedPeers.size, total: peerUniverse().length });
    }

    function peerListHtml(list) {
        if (!peerUniverse().length) {
            return `<div class="empty empty-sm">
                <span class="empty-icon">${icon('devices')}</span>
                <p class="empty-title">${escapeHtml(t('grp_no_peers_title'))}</p>
                <p class="empty-text">${escapeHtml(t('grp_no_peers_text'))}</p>
            </div>`;
        }
        if (!list.length) {
            return `<div class="empty empty-sm">
                <p class="empty-title">${escapeHtml(t('common_no_results'))}</p>
                <p class="empty-text">${escapeHtml(t('grp_peers_no_match', { q: peerQuery.trim() }))}</p>
            </div>`;
        }
        return list.map((peer) => {
            const id = String(peer.id ?? '');
            const title = peerTitle(peer);
            const meta = peerMeta(peer);
            const tags = peerTags(peer);
            const checked = selectedPeers.has(id);
            return `<label class="peer-pick">
                <input type="checkbox" value="${escapeHtml(id)}" data-peer-id="${escapeHtml(id)}" aria-label="${escapeHtml(t('grp_select_peer_aria', { title }))}"${checked ? ' checked' : ''}>
                <span class="peer-pick-main">
                    <span class="peer-pick-name">${escapeHtml(title)}</span>
                    ${meta ? `<span class="peer-pick-meta">${escapeHtml(meta)}</span>` : ''}
                    ${tags.length ? `<span class="peer-pick-tags">${tagChipsHtml(tags)}</span>` : ''}
                </span>
            </label>`;
        }).join('');
    }

    function peersPanelHtml() {
        return `<div class="drawer-section">
            <div class="drawer-section-head">
                <h3>${escapeHtml(t('grp_peers_panel_title'))}</h3>
                <span class="text-muted" id="gg-peer-count">${escapeHtml(peerCountText())}</span>
            </div>
            <div class="drawer-toolbar">
                <div class="search-field">
                    ${icon('search')}
                    <label class="sr-only" for="gg-peer-search">${escapeHtml(t('grp_peers_search_label'))}</label>
                    <input type="search" id="gg-peer-search" value="${escapeHtml(peerQuery)}" placeholder="${escapeHtml(t('ab_search_placeholder'))}" autocomplete="off" data-group-peer-search>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-group-action="select-all">${escapeHtml(t('grp_select_all'))}</button>
                <button type="button" class="btn btn-ghost btn-sm" data-group-action="select-none">${escapeHtml(t('grp_select_none'))}</button>
            </div>
            <div class="peer-pick-list" id="gg-peer-list" role="group" aria-label="${escapeHtml(t('ab_peers_title'))}">
                ${peerListHtml(visiblePeers())}
            </div>
            <div class="form-actions form-actions-end">
                <button type="button" class="btn btn-primary" data-group-action="save-peers">${escapeHtml(t('grp_save_peers'))}</button>
            </div>
        </div>`;
    }

    function sharesRowsHtml() {
        return drawerShares.map((share) => {
            if (!isObject(share)) {
                return '';
            }
            const userId = String(share.user_id ?? '');
            const username = String(share.username || '');
            const displayName = String(share.display_name || '').trim();
            const label = username || displayName || t('common_user_lower');
            const rule = normalizeRule(share.rule);
            return `<tr>
                <td>
                    <span class="cell-main">${escapeHtml(displayName || username || t('common_user'))}</span>
                    ${username ? `<span class="cell-sub">@${escapeHtml(username)}</span>` : ''}
                </td>
                <td><span class="badge badge-neutral">${escapeHtml(ruleLabel(rule))}</span></td>
                <td class="cell-actions">
                    <div class="groups-share-actions">
                        <select class="select input-sm" data-group-rule data-user-id="${escapeHtml(userId)}" aria-label="${escapeHtml(t('grp_share_rule_aria', { label }))}">${ruleOptionsHtml(rule)}</select>
                        <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-group-action="remove-share" data-user-id="${escapeHtml(userId)}" aria-label="${escapeHtml(t('grp_share_remove_aria', { label }))}" title="${escapeHtml(t('grp_share_remove_title'))}">${icon('trash', 'icon icon-sm')}</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }

    function sharesPanelHtml() {
        const table = drawerShares.length
            ? `<div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">${escapeHtml(t('common_username'))}</th>
                                <th scope="col">${escapeHtml(t('grp_rule_label'))}</th>
                                <th scope="col"><span class="sr-only">${escapeHtml(t('common_actions'))}</span></th>
                            </tr>
                        </thead>
                        <tbody>${sharesRowsHtml()}</tbody>
                    </table>
                </div>`
            : `<div class="empty empty-sm">
                    <span class="empty-icon">${icon('users')}</span>
                    <p class="empty-title">${escapeHtml(t('grp_shares_empty_title'))}</p>
                    <p class="empty-text">${escapeHtml(t('grp_shares_empty_text'))}</p>
                </div>`;

        const sharedIds = new Set(drawerShares.filter((share) => isObject(share)).map((share) => String(share.user_id ?? '')));
        const userOptions = drawerUsers
            .filter((user) => isObject(user) && !sharedIds.has(String(user.id ?? '')))
            .map((user) => {
                const username = String(user.username || '');
                const displayName = String(user.display_name || '').trim();
                const text = displayName ? `${displayName} (@${username})` : `@${username}`;
                return `<option value="${escapeHtml(String(user.id ?? ''))}">${escapeHtml(text)}</option>`;
            })
            .join('');

        const addForm = userOptions !== ''
            ? `<form id="gg-share-form" class="groups-share-add">
                    <div class="field">
                        <label for="gg-share-user">${escapeHtml(t('common_username'))}</label>
                        <select class="select" id="gg-share-user" name="user_id" required>${userOptions}</select>
                    </div>
                    <div class="field">
                        <label for="gg-share-rule">${escapeHtml(t('grp_rule_label'))}</label>
                        <select class="select" id="gg-share-rule" name="rule">${ruleOptionsHtml(1)}</select>
                    </div>
                    <button type="submit" class="btn btn-primary">${icon('plus', 'icon icon-sm')}<span>${escapeHtml(t('grp_share_button'))}</span></button>
                </form>`
            : `<p class="hint">${escapeHtml(t('grp_no_users_available'))}</p>`;

        return `<div class="drawer-section">
                <div class="drawer-section-head">
                    <h3>${escapeHtml(t('grp_shared_with'))}</h3>
                </div>
                ${table}
            </div>
            <div class="drawer-section">
                <div class="drawer-section-head">
                    <h3>${escapeHtml(t('grp_share_with_title'))}</h3>
                </div>
                ${addForm}
                <p class="hint">${escapeHtml(t('grp_rule_hint'))}</p>
            </div>`;
    }

    function renderDrawer() {
        if (!drawer) {
            return;
        }
        const group = drawerGroup || {};
        const name = String(group.name || t('common_group'));
        drawer.setTitle(t('grp_manage_title'), t('grp_drawer_subtitle', { name, count: countOf(group.peers_count) }));
        drawer.body.innerHTML = `
            <div class="tabs groups-tabs" role="tablist" aria-label="${escapeHtml(t('grp_tabs_aria'))}">
                <button type="button" class="tab${activeTab === 'peers' ? ' is-active' : ''}" role="tab" id="gg-tab-peers" aria-controls="gg-panel-peers" aria-selected="${activeTab === 'peers' ? 'true' : 'false'}" data-group-tab="peers">${escapeHtml(t('common_devices'))}</button>
                <button type="button" class="tab${activeTab === 'shares' ? ' is-active' : ''}" role="tab" id="gg-tab-shares" aria-controls="gg-panel-shares" aria-selected="${activeTab === 'shares' ? 'true' : 'false'}" data-group-tab="shares">${escapeHtml(t('grp_share_button'))}</button>
            </div>
            <section class="drawer-panel" id="gg-panel-peers" role="tabpanel" aria-labelledby="gg-tab-peers"${activeTab === 'peers' ? '' : ' hidden'}>
                ${peersPanelHtml()}
            </section>
            <section class="drawer-panel" id="gg-panel-shares" role="tabpanel" aria-labelledby="gg-tab-shares"${activeTab === 'shares' ? '' : ' hidden'}>
                ${sharesPanelHtml()}
            </section>`;
        hydrateTagStyles(drawer.body);
    }

    function refreshPeerList() {
        if (!drawer) {
            return;
        }
        const listEl = drawer.el.querySelector('#gg-peer-list');
        if (listEl) {
            listEl.innerHTML = peerListHtml(visiblePeers());
            hydrateTagStyles(listEl);
        }
        updatePeerCount();
    }

    function updatePeerCount() {
        if (!drawer) {
            return;
        }
        const countEl = drawer.el.querySelector('#gg-peer-count');
        if (countEl) {
            countEl.textContent = peerCountText();
        }
    }

    function syncTabState() {
        if (!drawer) {
            return;
        }
        drawer.el.querySelectorAll('[data-group-tab]').forEach((tab) => {
            const isActive = tab.dataset.groupTab === activeTab;
            tab.classList.toggle('is-active', isActive);
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        const peersPanel = drawer.el.querySelector('#gg-panel-peers');
        const sharesPanel = drawer.el.querySelector('#gg-panel-shares');
        if (peersPanel) {
            peersPanel.hidden = activeTab !== 'peers';
        }
        if (sharesPanel) {
            sharesPanel.hidden = activeTab !== 'shares';
        }
    }

    function setTab(name) {
        activeTab = name === 'shares' ? 'shares' : 'peers';
        syncTabState();
    }

    function applyDetail(detail, keepSelection) {
        const data = isObject(detail) ? detail : {};
        if (isObject(data.group)) {
            drawerGroup = data.group;
        }
        drawerPeers = Array.isArray(data.peers) ? data.peers.filter(isObject) : [];
        drawerAvailablePeers = Array.isArray(data.available_peers) ? data.available_peers.filter(isObject) : [];
        drawerShares = Array.isArray(data.shares) ? data.shares.filter(isObject) : [];
        drawerUsers = Array.isArray(data.available_users) ? data.available_users.filter(isObject) : [];

        if (keepSelection) {
            const valid = new Set(peerUniverse().map((peer) => String(peer.id)));
            selectedPeers = new Set(Array.from(selectedPeers).filter((id) => valid.has(id)));
        } else {
            selectedPeers = new Set(drawerPeers.map((peer) => String(peer.id)));
        }
        renderDrawer();
    }

    async function loadDetail(groupId, { keepSelection = false, silent = false } = {}) {
        const target = drawer;
        if (!target) {
            return;
        }
        const seq = ++detailSeq;
        if (!silent) {
            target.body.innerHTML = drawerLoadingHtml();
        }
        try {
            const detail = await api.get(`panel/api/groups/${encodeURIComponent(groupId)}`);
            if (seq !== detailSeq || drawer !== target) {
                return;
            }
            applyDetail(detail, keepSelection);
        } catch (error) {
            if (seq !== detailSeq || drawer !== target) {
                return;
            }
            const message = error && error.message ? error.message : t('grp_err_load');
            if (silent) {
                toast(message, 'error');
                return;
            }
            drawer.body.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('alert')}</span>
                    <p class="empty-title">${escapeHtml(t('grp_load_error_title'))}</p>
                    <p class="empty-text">${escapeHtml(message)}</p>
                    <button type="button" class="btn btn-secondary" data-group-action="retry-detail">${icon('refresh', 'icon icon-sm')}<span>${escapeHtml(t('common_retry'))}</span></button>
                </div>`;
        }
    }

    async function openManageDrawer(group) {
        if (!isObject(group) || group.id === undefined || group.id === null) {
            return;
        }
        if (drawer) {
            drawer.close('replace');
            drawer = null;
        }
        drawerSeq += 1;
        detailSeq += 1;
        const seq = drawerSeq;

        drawerGroup = group;
        drawerPeers = [];
        drawerAvailablePeers = [];
        drawerShares = [];
        drawerUsers = [];
        selectedPeers = new Set();
        peerQuery = '';
        activeTab = 'peers';

        const controller = openDrawer({
            title: t('grp_manage_title'),
            subtitle: String(group.name || ''),
            body: drawerLoadingHtml(),
            className: 'drawer-groups',
            onClose() {
                if (seq === drawerSeq) {
                    drawer = null;
                }
            },
        });
        drawer = controller;
        bindDrawerEvents(controller.el);
        await loadDetail(group.id);
    }

    async function savePeers(button) {
        if (!drawerGroup) {
            return;
        }
        const peerIds = Array.from(selectedPeers)
            .map((value) => Number(value))
            .filter((value) => Number.isInteger(value) && value > 0);
        if (button) {
            button.disabled = true;
        }
        try {
            const result = await api.put(`panel/api/groups/${encodeURIComponent(drawerGroup.id)}/peers`, { peer_ids: peerIds });
            const total = isObject(result) && result.peers_count !== undefined ? countOf(result.peers_count) : peerIds.length;
            toast(t(total === 1 ? 'grp_peers_saved_one' : 'grp_peers_saved_other', { count: total }), 'success');
            await loadDetail(drawerGroup.id, { keepSelection: true, silent: true });
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : t('grp_err_save_peers'), 'error');
            if (button) {
                button.disabled = false;
            }
        }
    }

    async function addShare(form) {
        if (!drawerGroup) {
            return;
        }
        const userSelect = form.querySelector('#gg-share-user');
        const ruleSelect = form.querySelector('#gg-share-rule');
        const userId = Number(userSelect ? userSelect.value : 0);
        const rule = normalizeRule(ruleSelect ? ruleSelect.value : 1);
        if (!Number.isInteger(userId) || userId <= 0) {
            toast(t('grp_err_select_user'), 'warning');
            return;
        }
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
            submit.disabled = true;
        }
        try {
            await api.post(`panel/api/groups/${encodeURIComponent(drawerGroup.id)}/shares`, { user_id: userId, rule });
            toast(t('toast_group_shared'), 'success');
            await loadDetail(drawerGroup.id, { keepSelection: true, silent: true });
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : t('grp_err_share'), 'error');
            if (submit) {
                submit.disabled = false;
            }
        }
    }

    async function removeShare(userId, button) {
        if (!drawerGroup) {
            return;
        }
        const id = Number(userId);
        if (!Number.isInteger(id) || id <= 0) {
            return;
        }
        const confirmed = await confirmDialog({
            title: t('grp_share_remove_title'),
            message: t('grp_share_remove_message'),
            confirmText: t('grp_share_remove_title'),
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        if (button) {
            button.disabled = true;
        }
        try {
            await api.del(`panel/api/groups/${encodeURIComponent(drawerGroup.id)}/shares/${encodeURIComponent(id)}`);
            toast(t('toast_share_removed'), 'success');
            await loadDetail(drawerGroup.id, { keepSelection: true, silent: true });
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : t('grp_err_remove_share'), 'error');
            if (button) {
                button.disabled = false;
            }
        }
    }

    async function updateShareRule(select) {
        if (!drawerGroup) {
            return;
        }
        const userId = Number(select.dataset.userId || 0);
        const rule = normalizeRule(select.value);
        if (!Number.isInteger(userId) || userId <= 0) {
            return;
        }
        select.disabled = true;
        try {
            await api.post(`panel/api/groups/${encodeURIComponent(drawerGroup.id)}/shares`, { user_id: userId, rule });
            toast(t('toast_rule_updated'), 'success');
            await loadDetail(drawerGroup.id, { keepSelection: true, silent: true });
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : t('grp_err_update_rule'), 'error');
            loadDetail(drawerGroup.id, { keepSelection: true, silent: true });
        }
    }

    function bindDrawerEvents(el) {
        el.addEventListener('click', (event) => {
            const tab = event.target.closest('[data-group-tab]');
            if (tab && el.contains(tab)) {
                setTab(tab.dataset.groupTab);
                return;
            }
            const button = event.target.closest('[data-group-action]');
            if (!button || button.disabled) {
                return;
            }
            const action = button.dataset.groupAction;
            if (action === 'select-all') {
                visiblePeers().forEach((peer) => selectedPeers.add(String(peer.id)));
                refreshPeerList();
            } else if (action === 'select-none') {
                visiblePeers().forEach((peer) => selectedPeers.delete(String(peer.id)));
                refreshPeerList();
            } else if (action === 'save-peers') {
                savePeers(button);
            } else if (action === 'remove-share') {
                removeShare(button.dataset.userId, button);
            } else if (action === 'retry-detail') {
                if (drawerGroup && drawerGroup.id !== undefined && drawerGroup.id !== null) {
                    loadDetail(drawerGroup.id);
                }
            }
        });

        el.addEventListener('input', (event) => {
            const input = event.target.closest('[data-group-peer-search]');
            if (!input) {
                return;
            }
            peerQuery = input.value;
            refreshPeerList();
        });

        el.addEventListener('change', (event) => {
            const check = event.target.closest('input[data-peer-id]');
            if (check) {
                const id = String(check.dataset.peerId || '');
                if (id === '') {
                    return;
                }
                if (check.checked) {
                    selectedPeers.add(id);
                } else {
                    selectedPeers.delete(id);
                }
                updatePeerCount();
                return;
            }
            const ruleSelect = event.target.closest('select[data-group-rule]');
            if (ruleSelect) {
                updateShareRule(ruleSelect);
            }
        });

        el.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            if (form.id === 'gg-share-form') {
                event.preventDefault();
                addShare(form);
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Eventos de la página                                                */
    /* ------------------------------------------------------------------ */

    tableWrap.addEventListener('click', (event) => {
        const button = event.target.closest('[data-group-action]');
        if (!button || button.disabled) {
            return;
        }
        const action = button.dataset.groupAction;
        if (action === 'retry') {
            load();
            return;
        }
        if (action === 'new') {
            openGroupModal(null);
            return;
        }
        const group = state.groups.find((item) => String(item.id) === button.dataset.groupId);
        if (!group) {
            return;
        }
        if (action === 'manage') {
            openManageDrawer(group);
        } else if (action === 'edit') {
            openGroupModal(group);
        } else if (action === 'delete') {
            deleteGroup(group);
        }
    });

    newButton?.addEventListener('click', () => {
        openGroupModal(null);
    });

    load();
}
