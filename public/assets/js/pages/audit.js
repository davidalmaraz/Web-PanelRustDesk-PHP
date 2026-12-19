// pages/audit.js — auditoría paginada con pestañas de conexiones y acciones.

import { api, normalizeList } from '../api.js';
import { t } from '../i18n.js';
import {
    escapeHtml,
    icon,
    toast,
    formatDateTime,
    formatRelative,
    paginationHtml,
    resolvePageClick,
    debounce,
    auditActionLabel,
    auditActionTone,
} from '../ui.js';

const PER_PAGE = 25;
const TYPES = ['conn', 'action'];

export function init() {
    const root = document.getElementById('audit-root');
    if (!root) {
        return;
    }

    const tabs = Array.from(root.querySelectorAll('[data-audit-type]'));
    const tableWrap = document.getElementById('audit-table-wrap');
    const paginationEl = document.getElementById('audit-pagination');
    const searchInput = document.getElementById('audit-q');
    const refreshBtn = document.getElementById('audit-refresh');

    const state = {
        type: 'conn',
        q: '',
        page: 1,
        pages: 1,
        total: 0,
        items: [],
        seq: 0,
    };

    function columnsFor(type) {
        return type === 'conn'
            ? [t('common_date'), t('common_device'), t('common_action'), t('common_ip'), t('common_uuid'), t('aud_col_conn')]
            : [t('common_date'), t('common_device'), t('common_action'), t('common_ip'), t('common_uuid')];
    }

    function renderSkeleton() {
        const columns = columnsFor(state.type);
        const head = columns.map((label) => `<th scope="col">${escapeHtml(label)}</th>`).join('');
        const rows = Array.from({ length: 6 }, () => {
            const cells = columns.map((_, index) => {
                if (index === 0) {
                    return '<td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>';
                }
                return '<td><span class="skeleton skeleton-text"></span></td>';
            }).join('');
            return `<tr class="skeleton-row" aria-hidden="true">${cells}</tr>`;
        }).join('');
        tableWrap.innerHTML = `
            <div class="table-wrap">
                <table class="table">
                    <thead><tr>${head}</tr></thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>`;
        paginationEl.innerHTML = '';
    }

    function renderError(message) {
        tableWrap.innerHTML = `
            <div class="empty">
                <span class="empty-icon">${icon('alert')}</span>
                <p class="empty-title">${escapeHtml(t('aud_error_title'))}</p>
                <p class="empty-text">${escapeHtml(message)}</p>
                <button type="button" class="btn btn-secondary" data-audit-action="retry">${icon('refresh', 'icon icon-sm')}<span>${escapeHtml(t('common_retry'))}</span></button>
            </div>`;
        paginationEl.innerHTML = '';
    }

    function renderEmpty() {
        if (state.q) {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('search')}</span>
                    <p class="empty-title">${escapeHtml(t('common_no_results'))}</p>
                    <p class="empty-text">${escapeHtml(t('aud_no_match', { q: state.q }))}</p>
                    <button type="button" class="btn btn-secondary" data-audit-action="clear-search">${escapeHtml(t('common_clear_search'))}</button>
                </div>`;
        } else {
            tableWrap.innerHTML = `
                <div class="empty">
                    <span class="empty-icon">${icon('audit')}</span>
                    <p class="empty-title">${escapeHtml(t(state.type === 'conn' ? 'aud_empty_conn_title' : 'aud_empty_action_title'))}</p>
                    <p class="empty-text">${escapeHtml(t('aud_empty_text'))}</p>
                </div>`;
        }
        paginationEl.innerHTML = '';
    }

    function renderTable() {
        if (!state.items.length) {
            renderEmpty();
            return;
        }

        const columns = columnsFor(state.type);
        const head = columns.map((label) => `<th scope="col">${escapeHtml(label)}</th>`).join('');

        const rows = state.items.map((record) => {
            const type = record.type === 'conn' ? 'conn' : (record.type || state.type);
            const tone = auditActionTone(record.action, type);
            const deviceName = record.device_alias || record.rustdesk_id || t('common_device_unknown');
            const subId = record.device_alias && record.rustdesk_id ? `<div class="cell-sub mono">${escapeHtml(record.rustdesk_id)}</div>` : '';
            const actionBadge = `<span class="badge badge-${tone}" title="${escapeHtml(String(record.action || ''))}">${escapeHtml(auditActionLabel(record.action))}</span>`;
            const uuid = record.uuid
                ? `<span class="mono cell-note" title="${escapeHtml(record.uuid)}">${escapeHtml(record.uuid)}</span>`
                : '<span class="text-muted">—</span>';

            const cells = [
                `<td><div class="cell-main">${escapeHtml(formatDateTime(record.created_at))}</div><div class="cell-sub" title="${escapeHtml(formatDateTime(record.created_at))}">${escapeHtml(formatRelative(record.created_at))}</div></td>`,
                `<td><div class="cell-main">${escapeHtml(deviceName)}</div>${subId}</td>`,
                `<td>${actionBadge}</td>`,
                `<td>${record.ip ? `<span class="mono">${escapeHtml(record.ip)}</span>` : '<span class="text-muted">—</span>'}</td>`,
                `<td>${uuid}</td>`,
            ];
            if (state.type === 'conn') {
                const connId = record.conn_id === null || record.conn_id === undefined || record.conn_id === ''
                    ? '<span class="text-muted">—</span>'
                    : `<span class="mono">${escapeHtml(String(record.conn_id))}</span>`;
                cells.push(`<td>${connId}</td>`);
            }
            return `<tr>${cells.join('')}</tr>`;
        }).join('');

        tableWrap.innerHTML = `
            <div class="table-wrap">
                <table class="table">
                    <thead><tr>${head}</tr></thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>`;
        paginationEl.innerHTML = paginationHtml(state.page, state.pages, state.total);
    }

    async function load({ background = false } = {}) {
        const seq = ++state.seq;
        if (!background) {
            renderSkeleton();
        }
        try {
            const response = await api.get('panel/api/audit', {
                query: {
                    type: state.type,
                    page: state.page,
                    per_page: PER_PAGE,
                    q: state.q,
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
            renderTable();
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

    function selectTab(type, { focusTab = false, reload = true } = {}) {
        if (!TYPES.includes(type)) {
            return;
        }
        const changed = state.type !== type;
        state.type = type;
        if (changed) {
            state.page = 1;
        }
        tabs.forEach((tab) => {
            const active = tab.dataset.auditType === type;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            if (active) {
                tableWrap.setAttribute('aria-labelledby', tab.id);
                if (focusTab) {
                    tab.focus();
                }
            }
        });
        if (changed && reload) {
            load();
        }
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            selectTab(tab.dataset.auditType);
        });
        tab.addEventListener('keydown', (event) => {
            const currentIndex = TYPES.indexOf(tab.dataset.auditType);
            let nextIndex = null;
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                nextIndex = (currentIndex + 1) % TYPES.length;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                nextIndex = (currentIndex - 1 + TYPES.length) % TYPES.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = TYPES.length - 1;
            }
            if (nextIndex !== null) {
                event.preventDefault();
                selectTab(TYPES[nextIndex], { focusTab: true });
            }
        });
    });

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

    refreshBtn?.addEventListener('click', () => {
        load({ background: true });
    });

    tableWrap.addEventListener('click', (event) => {
        const button = event.target.closest('[data-audit-action]');
        if (!button) {
            return;
        }
        if (button.dataset.auditAction === 'retry') {
            load();
        } else if (button.dataset.auditAction === 'clear-search') {
            state.q = '';
            state.page = 1;
            if (searchInput) {
                searchInput.value = '';
            }
            load();
        }
    });

    paginationEl.addEventListener('click', (event) => {
        const next = resolvePageClick(event, state.page, state.pages);
        if (next === null) {
            return;
        }
        state.page = next;
        load();
    });

    selectTab(state.type, { reload: false });
    load();
}
