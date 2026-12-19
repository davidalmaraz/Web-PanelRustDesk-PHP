// pages/users.js — CRUD de usuarios, revocación de sesiones y protección de auto-borrado.

import { api, normalizeList } from '../api.js';
import { t } from '../i18n.js';
import {
    escapeHtml,
    icon,
    toast,
    confirmDialog,
    openModal,
    formatDateTime,
    formatRelative,
    initialsOf,
} from '../ui.js';

export function init() {
    const root = document.getElementById('users-root');
    if (!root) {
        return;
    }

    const tableWrap = document.getElementById('users-table-wrap');
    const newButton = document.getElementById('user-new');

    const state = {
        users: [],
        me: null,
        seq: 0,
    };

    function skeleton() {
        const rows = Array.from({ length: 5 }, () => `
            <tr class="skeleton-row" aria-hidden="true">
                <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
            </tr>`).join('');
        tableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">${escapeHtml(t('common_username'))}</th>
                        <th scope="col">${escapeHtml(t('common_name'))}</th>
                        <th scope="col">${escapeHtml(t('common_email_col'))}</th>
                        <th scope="col">${escapeHtml(t('usr_col_role'))}</th>
                        <th scope="col">${escapeHtml(t('common_status'))}</th>
                        <th scope="col">${escapeHtml(t('usr_last_access'))}</th>
                        <th scope="col"><span class="sr-only">${escapeHtml(t('common_actions'))}</span></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
    }

    function renderError(message) {
        tableWrap.innerHTML = `
            <div class="empty">
                <span class="empty-icon">${icon('alert')}</span>
                <p class="empty-title">${escapeHtml(t('usr_error_title'))}</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary" data-user-action="retry">${icon('refresh', 'icon icon-sm')}<span>${escapeHtml(t('common_retry'))}</span></button>
            </div>`;
    }

    function render() {
        if (!state.users.length) {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('users')}</span>
                    <p class="empty-title">${escapeHtml(t('usr_empty_title'))}</p>
                    <p class="empty-text">${escapeHtml(t('usr_empty_text'))}</p>
                </div>`;
            return;
        }

        const meId = state.me ? Number(state.me.id) : 0;
        const rows = state.users.map((user) => {
            const id = escapeHtml(String(user.id ?? ''));
            const username = user.username || '—';
            const usernameAttr = escapeHtml(username);
            const displayName = user.display_name || '';
            const fullName = escapeHtml(displayName || '—');
            const isSelf = meId !== 0 && Number(user.id) === meId;
            const isAdmin = Number(user.is_admin) === 1;
            const isActive = Number(user.status) === 1;
            const roleBadge = isAdmin
                ? `<span class="badge badge-accent role-badge">${icon('shield', 'icon icon-xs')}${escapeHtml(t('role_admin'))}</span>`
                : `<span class="badge badge-neutral">${escapeHtml(t('role_user'))}</span>`;
            const statusBadge = isActive
                ? `<span class="badge badge-success"><span class="badge-dot"></span>${escapeHtml(t('usr_status_active'))}</span>`
                : `<span class="badge badge-danger"><span class="badge-dot"></span>${escapeHtml(t('usr_status_disabled'))}</span>`;
            const lastAccess = user.last_login_at
                ? `<span title="${escapeHtml(formatDateTime(user.last_login_at))}">${escapeHtml(formatRelative(user.last_login_at))}</span>`
                : `<span class="text-muted">${escapeHtml(t('usr_never'))}</span>`;
            const deleteTitle = isSelf ? t('usr_cannot_delete_self') : t('usr_delete_aria', { username });
            return `<tr>
                <td>
                    <div class="user-cell">
                        <span class="avatar avatar-sm" aria-hidden="true">${escapeHtml(initialsOf(displayName || username, username))}</span>
                        <div class="user-cell-info">
                            <span class="cell-main">${usernameAttr}</span>
                        </div>
                    </div>
                </td>
                <td>${fullName}</td>
                <td>${escapeHtml(user.email || '—')}</td>
                <td>${roleBadge}</td>
                <td>${statusBadge}</td>
                <td>${lastAccess}</td>
                <td class="cell-actions">
                    <button type="button" class="icon-btn icon-btn-sm" data-user-action="edit" data-user-id="${id}" aria-label="${escapeHtml(t('usr_edit_aria', { username }))}" title="${escapeHtml(t('common_edit'))}">${icon('edit', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm" data-user-action="revoke" data-user-id="${id}" aria-label="${escapeHtml(t('usr_revoke_title'))}" title="${escapeHtml(t('usr_revoke_title'))}">${icon('key', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-user-action="delete" data-user-id="${id}" aria-label="${escapeHtml(deleteTitle)}" title="${escapeHtml(deleteTitle)}"${isSelf ? ' disabled' : ''}>${icon('trash', 'icon icon-sm')}</button>
                </td>
            </tr>`;
        }).join('');

        tableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">${escapeHtml(t('common_username'))}</th>
                        <th scope="col">${escapeHtml(t('common_name'))}</th>
                        <th scope="col">${escapeHtml(t('common_email_col'))}</th>
                        <th scope="col">${escapeHtml(t('usr_col_role'))}</th>
                        <th scope="col">${escapeHtml(t('common_status'))}</th>
                        <th scope="col">${escapeHtml(t('usr_last_access'))}</th>
                        <th scope="col"><span class="sr-only">${escapeHtml(t('common_actions'))}</span></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
    }

    async function load({ background = false } = {}) {
        const seq = ++state.seq;
        if (!background) {
            skeleton();
        }
        try {
            const [me, usersResponse] = await Promise.all([
                api.get('panel/api/me'),
                api.get('panel/api/users'),
            ]);
            if (seq !== state.seq) {
                return;
            }
            state.me = me && typeof me === 'object' ? me : null;
            state.users = normalizeList(usersResponse).items.filter((user) => user && typeof user === 'object');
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

    function openUserModal(user) {
        const isEdit = Boolean(user && user.id);
        const u = user || {
            username: '',
            display_name: '',
            email: '',
            note: '',
            is_admin: 0,
            status: 1,
        };
        const adminChecked = Number(u.is_admin) === 1 ? ' checked' : '';
        const statusChecked = isEdit ? (Number(u.status) === 1 ? ' checked' : '') : ' checked';
        const passwordRequired = isEdit ? '' : ' required';
        const passwordHint = isEdit
            ? t('usr_password_hint_edit')
            : t('common_password_min_hint');

        openModal({
            title: isEdit ? t('usr_edit_title') : t('usr_new'),
            size: 'md',
            body: `<form id="user-form" class="form-stack">
                <div class="form-grid-2">
                    <div class="field">
                        <label for="uf-username">${escapeHtml(t('common_username'))}</label>
                        <input class="input" id="uf-username" name="username" type="text" value="${escapeHtml(u.username || '')}" required maxlength="64" autocomplete="off" autocapitalize="none" spellcheck="false" data-autofocus>
                    </div>
                    <div class="field">
                        <label for="uf-display">${escapeHtml(t('common_display_name'))}</label>
                        <input class="input" id="uf-display" name="display_name" type="text" value="${escapeHtml(u.display_name || '')}" maxlength="128" autocomplete="off">
                    </div>
                </div>
                <div class="field">
                    <label for="uf-email">${escapeHtml(t('common_email'))}</label>
                    <input class="input" id="uf-email" name="email" type="email" value="${escapeHtml(u.email || '')}" maxlength="190" autocomplete="off">
                </div>
                <div class="field">
                    <label for="uf-password">${escapeHtml(t('common_password'))}</label>
                    <input class="input" id="uf-password" name="password" type="password" minlength="10"${passwordRequired} autocomplete="new-password" placeholder="${escapeHtml(isEdit ? t('usr_password_placeholder_edit') : t('common_password_min_placeholder'))}">
                    <p class="hint">${escapeHtml(passwordHint)}</p>
                </div>
                <div class="field">
                    <label for="uf-note">${escapeHtml(t('common_note'))}</label>
                    <input class="input" id="uf-note" name="note" type="text" value="${escapeHtml(u.note || '')}" maxlength="255" autocomplete="off">
                </div>
                <div class="checkbox-stack">
                    <label class="checkbox-item">
                        <input type="checkbox" name="is_admin" value="1"${adminChecked}>
                        <span>${escapeHtml(t('role_admin'))} <small class="hint-inline">${escapeHtml(t('usr_admin_hint'))}</small></span>
                    </label>
                    <label class="checkbox-item">
                        <input type="checkbox" name="status" value="1"${statusChecked}>
                        <span>${escapeHtml(t('usr_active_account'))}</span>
                    </label>
                </div>
                <div class="modal-inline-actions">
                    <button type="button" class="btn btn-secondary" data-modal-cancel>${escapeHtml(t('common_cancel'))}</button>
                    <button type="submit" class="btn btn-primary">${escapeHtml(isEdit ? t('common_save') : t('usr_create'))}</button>
                </div>
            </form>`,
            onMount(el, close) {
                el.querySelector('[data-modal-cancel]')?.addEventListener('click', () => close('cancel'));
                const form = el.querySelector('#user-form');
                form?.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const data = new FormData(form);
                    const password = String(data.get('password') || '');
                    if (!isEdit && password === '') {
                        toast(t('usr_password_required'), 'warning');
                        return;
                    }
                    const payload = {
                        username: String(data.get('username') || '').trim(),
                        display_name: String(data.get('display_name') || '').trim(),
                        email: String(data.get('email') || '').trim(),
                        note: String(data.get('note') || '').trim(),
                        is_admin: form.querySelector('input[name="is_admin"]').checked ? 1 : 0,
                        status: form.querySelector('input[name="status"]').checked ? 1 : 0,
                    };
                    if (password !== '') {
                        payload.password = password;
                    }
                    const submit = form.querySelector('[type="submit"]');
                    if (submit) {
                        submit.disabled = true;
                    }
                    try {
                        if (isEdit) {
                            await api.put(`panel/api/users/${encodeURIComponent(user.id)}`, payload);
                            toast(t('toast_user_updated'), 'success');
                        } else {
                            await api.post('panel/api/users', payload);
                            toast(t('toast_user_created'), 'success');
                        }
                        close('saved');
                        load({ background: true });
                    } catch (error) {
                        toast(error && error.message ? error.message : t('usr_err_save'), 'error');
                        if (submit) {
                            submit.disabled = false;
                        }
                    }
                });
            },
        });
    }

    async function revokeSessions(user) {
        const confirmed = await confirmDialog({
            title: t('usr_revoke_title'),
            message: t('usr_revoke_message', { username: user.username }),
            confirmText: t('usr_revoke_title'),
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del('panel/api/tokens', { query: { user_id: user.id } });
            toast(t('toast_sessions_revoked', { username: user.username }), 'success');
        } catch (error) {
            toast(error && error.message ? error.message : t('usr_err_revoke'), 'error');
        }
    }

    async function deleteUser(user) {
        if (state.me && Number(state.me.id) === Number(user.id)) {
            toast(t('usr_cannot_delete_self'), 'warning');
            return;
        }
        const confirmed = await confirmDialog({
            title: t('usr_delete_title'),
            message: t('usr_delete_message', { username: user.username }),
            confirmText: t('usr_delete_title'),
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/users/${encodeURIComponent(user.id)}`);
            toast(t('toast_user_deleted'), 'success');
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : t('usr_err_delete'), 'error');
        }
    }

    tableWrap.addEventListener('click', (event) => {
        const button = event.target.closest('[data-user-action]');
        if (!button || button.disabled) {
            return;
        }
        const action = button.dataset.userAction;
        if (action === 'retry') {
            load();
            return;
        }
        const user = state.users.find((item) => String(item.id) === button.dataset.userId);
        if (!user) {
            return;
        }
        if (action === 'edit') {
            openUserModal(user);
        } else if (action === 'revoke') {
            revokeSessions(user);
        } else if (action === 'delete') {
            deleteUser(user);
        }
    });

    newButton?.addEventListener('click', () => {
        openUserModal(null);
    });

    load();
}
