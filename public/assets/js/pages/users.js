// pages/users.js — CRUD de usuarios, revocación de sesiones y protección de auto-borrado.

import { api, normalizeList } from '../api.js';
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
                        <th scope="col">Usuario</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Email</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Último acceso</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
    }

    function renderError(message) {
        tableWrap.innerHTML = `
            <div class="empty">
                <span class="empty-icon">${icon('alert')}</span>
                <p class="empty-title">No se pudieron cargar los usuarios</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary" data-user-action="retry">${icon('refresh', 'icon icon-sm')}<span>Reintentar</span></button>
            </div>`;
    }

    function render() {
        if (!state.users.length) {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('users')}</span>
                    <p class="empty-title">Sin usuarios</p>
                    <p class="empty-text">Crea una cuenta para que alguien pueda acceder al panel.</p>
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
                ? `<span class="badge badge-accent role-badge">${icon('shield', 'icon icon-xs')}Administrador</span>`
                : '<span class="badge badge-neutral">Usuario</span>';
            const statusBadge = isActive
                ? '<span class="badge badge-success"><span class="badge-dot"></span>Activo</span>'
                : '<span class="badge badge-danger"><span class="badge-dot"></span>Deshabilitado</span>';
            const lastAccess = user.last_login_at
                ? `<span title="${escapeHtml(formatDateTime(user.last_login_at))}">${escapeHtml(formatRelative(user.last_login_at))}</span>`
                : '<span class="text-muted">Nunca</span>';
            const deleteTitle = isSelf ? 'No puedes eliminar tu propio usuario' : `Eliminar usuario ${usernameAttr}`;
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
                    <button type="button" class="icon-btn icon-btn-sm" data-user-action="edit" data-user-id="${id}" aria-label="Editar usuario ${usernameAttr}" title="Editar">${icon('edit', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm" data-user-action="revoke" data-user-id="${id}" aria-label="Revocar sesiones de clientes" title="Revocar sesiones de clientes">${icon('key', 'icon icon-sm')}</button>
                    <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-user-action="delete" data-user-id="${id}" aria-label="${escapeHtml(deleteTitle)}" title="${escapeHtml(deleteTitle)}"${isSelf ? ' disabled' : ''}>${icon('trash', 'icon icon-sm')}</button>
                </td>
            </tr>`;
        }).join('');

        tableWrap.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Usuario</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Email</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Último acceso</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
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
            const message = error && error.message ? error.message : 'Error desconocido.';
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
            ? 'Solo completa este campo si quieres cambiar la contraseña. Mínimo 10 caracteres.'
            : 'Mínimo 10 caracteres.';

        openModal({
            title: isEdit ? 'Editar usuario' : 'Nuevo usuario',
            size: 'md',
            body: `<form id="user-form" class="form-stack">
                <div class="form-grid-2">
                    <div class="field">
                        <label for="uf-username">Usuario</label>
                        <input class="input" id="uf-username" name="username" type="text" value="${escapeHtml(u.username || '')}" required maxlength="64" autocomplete="off" autocapitalize="none" spellcheck="false" data-autofocus>
                    </div>
                    <div class="field">
                        <label for="uf-display">Nombre visible</label>
                        <input class="input" id="uf-display" name="display_name" type="text" value="${escapeHtml(u.display_name || '')}" maxlength="128" autocomplete="off">
                    </div>
                </div>
                <div class="field">
                    <label for="uf-email">Correo electrónico</label>
                    <input class="input" id="uf-email" name="email" type="email" value="${escapeHtml(u.email || '')}" maxlength="190" autocomplete="off">
                </div>
                <div class="field">
                    <label for="uf-password">Contraseña</label>
                    <input class="input" id="uf-password" name="password" type="password" minlength="10"${passwordRequired} autocomplete="new-password" placeholder="${isEdit ? 'Dejar vacío para no cambiarla' : 'Mínimo 10 caracteres'}">
                    <p class="hint">${passwordHint}</p>
                </div>
                <div class="field">
                    <label for="uf-note">Nota</label>
                    <input class="input" id="uf-note" name="note" type="text" value="${escapeHtml(u.note || '')}" maxlength="255" autocomplete="off">
                </div>
                <div class="checkbox-stack">
                    <label class="checkbox-item">
                        <input type="checkbox" name="is_admin" value="1"${adminChecked}>
                        <span>Administrador <small class="hint-inline">Acceso total al panel y a la gestión de usuarios y ajustes.</small></span>
                    </label>
                    <label class="checkbox-item">
                        <input type="checkbox" name="status" value="1"${statusChecked}>
                        <span>Cuenta activa</span>
                    </label>
                </div>
                <div class="modal-inline-actions">
                    <button type="button" class="btn btn-secondary" data-modal-cancel>Cancelar</button>
                    <button type="submit" class="btn btn-primary">${isEdit ? 'Guardar cambios' : 'Crear usuario'}</button>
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
                        toast('La contraseña es obligatoria para crear un usuario', 'warning');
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
                            toast('Usuario actualizado', 'success');
                        } else {
                            await api.post('panel/api/users', payload);
                            toast('Usuario creado', 'success');
                        }
                        close('saved');
                        load({ background: true });
                    } catch (error) {
                        toast(error && error.message ? error.message : 'No se pudo guardar el usuario', 'error');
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
            title: 'Revocar sesiones',
            message: `Se cerrarán todas las sesiones abiertas de «${user.username}». El usuario tendrá que iniciar sesión de nuevo en sus clientes. No cierra tu sesión actual del panel; solo los clientes RustDesk.`,
            confirmText: 'Revocar sesiones',
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del('panel/api/tokens', { query: { user_id: user.id } });
            toast(`Sesiones revocadas para ${user.username}`, 'success');
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudieron revocar las sesiones', 'error');
        }
    }

    async function deleteUser(user) {
        if (state.me && Number(state.me.id) === Number(user.id)) {
            toast('No puedes eliminar tu propio usuario', 'warning');
            return;
        }
        const confirmed = await confirmDialog({
            title: 'Eliminar usuario',
            message: `¿Eliminar al usuario «${user.username}»? Esta acción no se puede deshacer.`,
            confirmText: 'Eliminar usuario',
            danger: true,
        });
        if (!confirmed) {
            return;
        }
        try {
            await api.del(`panel/api/users/${encodeURIComponent(user.id)}`);
            toast('Usuario eliminado', 'success');
            load({ background: true });
        } catch (error) {
            toast(error && error.message ? error.message : 'No se pudo eliminar el usuario', 'error');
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
