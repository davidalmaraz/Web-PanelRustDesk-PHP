// pages/dashboard.js — resumen, guía de conexión y polling cada 30 s.

import { api, url } from '../api.js';
import {
  escapeHtml,
  icon,
  toast,
  copyText,
  formatDateTime,
  formatRelative,
  formatNumber,
  formatThreshold,
  auditActionLabel,
  auditActionTone,
} from '../ui.js';

const POLL_MS = 30000;

export function init() {
    const root = document.getElementById('dashboard-root');
    if (!root) {
        return;
    }

    const statsGrid = document.getElementById('stats-grid');
    const recentDevices = document.getElementById('recent-devices');
    const recentAudits = document.getElementById('recent-audits');
    const dashError = document.getElementById('dash-error');
    const refreshBtn = document.getElementById('dash-refresh');
    const apiUrlInput = document.getElementById('guide-api-url');
    const copyUrlBtn = document.getElementById('guide-copy-url');
    const copyInstructionsBtn = document.getElementById('guide-copy-instructions');
    const thresholdEl = document.getElementById('guide-threshold');
    const lastHeartbeatEl = document.getElementById('guide-last-heartbeat');

    let pollTimer = null;
    let requestSeq = 0;

    function onlineBadge(online) {
        return online
            ? '<span class="badge badge-success"><span class="badge-dot"></span>En línea</span>'
            : '<span class="badge badge-neutral"><span class="badge-dot"></span>Fuera de línea</span>';
    }

    function skeletonTable() {
        const rows = Array.from({ length: 4 }, () => `
            <tr class="skeleton-row" aria-hidden="true">
                <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                <td><span class="skeleton skeleton-text"></span></td>
                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
            </tr>`).join('');
        return `<div class="table-wrap"><table class="table">
            <thead><tr>
                <th scope="col">Equipo</th><th scope="col">ID</th><th scope="col">SO</th><th scope="col">Estado</th><th scope="col">Último visto</th><th scope="col"><span class="sr-only">Acciones</span></th>
            </tr></thead>
            <tbody>${rows}</tbody>
        </table></div>`;
    }

    function renderSkeletons() {
        statsGrid.innerHTML = Array.from({ length: 4 }, () => `
            <article class="stat-card card" aria-hidden="true">
                <div class="stat-head"><span class="skeleton skeleton-circle"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></div>
                <span class="skeleton skeleton-value"></span>
                <span class="skeleton skeleton-text skeleton-text-sm"></span>
            </article>`).join('');
        recentDevices.innerHTML = skeletonTable();
        recentAudits.innerHTML = Array.from({ length: 4 }, () => `
            <div class="feed-item" aria-hidden="true">
                <span class="skeleton skeleton-circle"></span>
                <div class="feed-content"><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></div>
            </div>`).join('');
    }

    function renderStats(data) {
        const devices = Number(data.devices) || 0;
        const online = Number(data.online) || 0;
        const offline = Number(data.offline) || 0;
        const users = Number(data.users) || 0;
        const connections = Number(data.connections_today) || 0;
        const onlinePercent = devices > 0 ? Math.round((online / devices) * 100) : 0;

        statsGrid.innerHTML = `
            <article class="stat-card card">
                <div class="stat-head">
                    <span class="stat-icon stat-icon-accent">${icon('devices')}</span>
                    <h3 class="stat-label">Equipos</h3>
                </div>
                <p class="stat-value">${escapeHtml(formatNumber(devices))}</p>
                <p class="stat-foot">
                    <span class="delta ${online > 0 ? 'delta-success' : 'delta-neutral'}">${escapeHtml(formatNumber(online))} en línea</span>
                    <span class="delta ${offline > 0 ? 'delta-neutral' : 'delta-success'}">${escapeHtml(formatNumber(offline))} fuera</span>
                </p>
            </article>
            <article class="stat-card card">
                <div class="stat-head">
                    <span class="stat-icon stat-icon-success">${icon('activity')}</span>
                    <h3 class="stat-label">En línea</h3>
                </div>
                <p class="stat-value">${escapeHtml(formatNumber(online))}</p>
                <p class="stat-foot">
                    <span class="delta ${devices > 0 ? 'delta-success' : 'delta-neutral'}">${devices > 0 ? `${escapeHtml(String(onlinePercent))}% del total` : 'Sin equipos'}</span>
                </p>
            </article>
            <article class="stat-card card">
                <div class="stat-head">
                    <span class="stat-icon stat-icon-info">${icon('users')}</span>
                    <h3 class="stat-label">Usuarios</h3>
                </div>
                <p class="stat-value">${escapeHtml(formatNumber(users))}</p>
                <p class="stat-foot">Cuentas con acceso al panel</p>
            </article>
            <article class="stat-card card">
                <div class="stat-head">
                    <span class="stat-icon stat-icon-warning">${icon('link')}</span>
                    <h3 class="stat-label">Conexiones hoy</h3>
                </div>
                <p class="stat-value">${escapeHtml(formatNumber(connections))}</p>
                <p class="stat-foot">Registradas en el día</p>
            </article>
        `;
    }

    function renderDevices(items) {
        if (!Array.isArray(items) || !items.length) {
            recentDevices.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('devices')}</span>
                    <p class="empty-title">Aún no hay equipos registrados</p>
                    <p class="empty-text">Cuando un cliente RustDesk se conecte usando la URL de la API aparecerá aquí.</p>
                </div>`;
            return;
        }

        const rows = items.map((device) => {
            const id = device.rustdesk_id || '';
            const name = device.alias || device.hostname || id || 'Equipo sin nombre';
            const sub = [device.hostname && device.alias ? device.hostname : '', device.client_name || ''].filter(Boolean).join(' · ') || device.username || '';
            const detailHref = id ? `${url('panel/devices')}?q=${encodeURIComponent(id)}` : url('panel/devices');
            return `<tr>
                <td>
                    <div class="cell-main">${escapeHtml(name)}</div>
                    ${sub ? `<div class="cell-sub">${escapeHtml(sub)}</div>` : ''}
                </td>
                <td><span class="mono">${escapeHtml(id || '—')}</span></td>
                <td>${escapeHtml(device.os || '—')}</td>
                <td>${onlineBadge(Boolean(device.online))}</td>
                <td title="${escapeHtml(formatDateTime(device.last_seen_at))}">${escapeHtml(formatRelative(device.last_seen_at))}</td>
                <td class="cell-actions">
                    <a class="btn btn-ghost btn-sm" href="${escapeHtml(detailHref)}">Abrir</a>
                </td>
            </tr>`;
        }).join('');

        recentDevices.innerHTML = `
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Equipo</th>
                            <th scope="col">ID</th>
                            <th scope="col">SO</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Último visto</th>
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>`;
    }

    function renderAudits(items) {
        if (!Array.isArray(items) || !items.length) {
            recentAudits.innerHTML = `
                <div class="empty empty-sm">
                    <span class="empty-icon">${icon('activity')}</span>
                    <p class="empty-title">Sin actividad reciente</p>
                    <p class="empty-text">Las conexiones y acciones registradas por los clientes aparecerán aquí.</p>
                </div>`;
            return;
        }

        const feed = items.map((record) => {
            const type = record.type === 'conn' ? 'conn' : 'action';
            const tone = auditActionTone(record.action, type);
            const actionIcon = type === 'conn' ? 'link' : 'activity';
            const deviceLabel = record.device_alias || record.rustdesk_id || 'Equipo desconocido';
            return `<div class="feed-item">
                <span class="feed-icon badge-${tone}">${icon(actionIcon, 'icon icon-sm')}</span>
                <div class="feed-content">
                    <p class="feed-title"><span class="badge badge-${tone}">${escapeHtml(auditActionLabel(record.action))}</span></p>
                    <p class="feed-meta">${escapeHtml(deviceLabel)} · <span title="${escapeHtml(formatDateTime(record.created_at))}">${escapeHtml(formatRelative(record.created_at))}</span></p>
                    ${record.ip ? `<p class="feed-meta mono">${escapeHtml(record.ip)}</p>` : ''}
                </div>
            </div>`;
        }).join('');

        recentAudits.innerHTML = `<div class="feed-list">${feed}</div>`;
    }

    function renderGuide(data) {
        const apiUrl = String(data.api_url || url('api'));
        apiUrlInput.value = apiUrl;
        thresholdEl.textContent = formatThreshold(data.threshold_seconds);
        if (data.last_heartbeat_at) {
            lastHeartbeatEl.textContent = formatRelative(data.last_heartbeat_at);
            lastHeartbeatEl.setAttribute('title', formatDateTime(data.last_heartbeat_at));
        } else {
            lastHeartbeatEl.textContent = 'sin latidos todavía';
            lastHeartbeatEl.removeAttribute('title');
        }
    }

    function render(data) {
        renderStats(data);
        renderDevices(data.recent_devices);
        renderAudits(data.recent_audits);
        renderGuide(data);
    }

    function showError(message) {
        dashError.hidden = false;
        dashError.innerHTML = `
            <div class="alert alert-danger" role="alert">
                ${icon('alert')}
                <div class="alert-body">
                    <strong>No se pudieron cargar los datos.</strong> ${escapeHtml(message)}
                    <button type="button" class="btn btn-secondary btn-sm" data-retry-dashboard>Reintentar</button>
                </div>
            </div>`;
        statsGrid.innerHTML = '';
        recentDevices.innerHTML = '';
        recentAudits.innerHTML = '';
    }

    async function load({ initial = false, notifyError = false } = {}) {
        const seq = ++requestSeq;
        if (initial) {
            dashError.hidden = true;
            dashError.innerHTML = '';
            renderSkeletons();
        }
        if (notifyError) {
            refreshBtn.disabled = true;
        }
        try {
            const data = await api.get('panel/api/stats');
            if (seq !== requestSeq) {
                return;
            }
            if (!data || typeof data !== 'object') {
                throw new Error('Respuesta inesperada del servidor.');
            }
            dashError.hidden = true;
            dashError.innerHTML = '';
            render(data);
        } catch (error) {
            if (seq !== requestSeq) {
                return;
            }
            const message = error && error.message ? error.message : 'Error desconocido.';
            if (initial) {
                showError(message);
            } else if (notifyError) {
                toast(message, 'error');
            }
        } finally {
            if (seq === requestSeq) {
                refreshBtn.disabled = false;
            }
        }
    }

    function stopPolling() {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function startPolling() {
        stopPolling();
        if (document.visibilityState === 'visible') {
            pollTimer = window.setInterval(() => {
                if (document.visibilityState === 'visible') {
                    load();
                }
            }, POLL_MS);
        }
    }

    refreshBtn.addEventListener('click', () => {
        load({ notifyError: true });
    });

    root.addEventListener('click', (event) => {
        if (event.target.closest('[data-retry-dashboard]')) {
            load({ initial: true });
        }
    });

    copyUrlBtn.addEventListener('click', () => {
        copyText(apiUrlInput.value, 'URL de la API copiada');
    });

    copyInstructionsBtn.addEventListener('click', () => {
        const apiUrl = apiUrlInput.value || url('api');
        const text = `RustDesk → Ajustes → Red: pega ${apiUrl} en «Servidor API». Deja vacíos «Servidor ID», «Servidor Relay» y «Key». Después inicia sesión en el cliente con tu usuario del panel.`;
        copyText(text, 'Indicaciones copiadas');
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            load();
            startPolling();
        } else {
            stopPolling();
        }
    });

    window.addEventListener('pagehide', stopPolling);

    load({ initial: true });
    startPolling();
}
