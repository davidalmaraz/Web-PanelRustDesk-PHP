// ui.js — componentes reutilizables: toasts, modales, drawer, confirmaciones,
// portapapeles, formateadores y helpers de render.

import { t, currentLocale } from './i18n.js';

/* ------------------------------------------------------------------ */
/* Utilidades generales                                                */
/* ------------------------------------------------------------------ */

const HTML_ESCAPES = {
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;',
};

export function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (ch) => HTML_ESCAPES[ch]);
}

export function icon(name, className = 'icon') {
  return `<svg class="${className}" aria-hidden="true" focusable="false"><use href="#i-${name}"></use></svg>`;
}

export function debounce(fn, wait = 300) {
  let timer = null;
  return function debounced(...args) {
    if (timer) {
      window.clearTimeout(timer);
    }
    timer = window.setTimeout(() => {
      timer = null;
      fn.apply(this, args);
    }, wait);
  };
}

export function initialsOf(name, fallback = 'U') {
  const text = String(name ?? '').trim();
  if (!text) {
    return String(fallback || 'U').slice(0, 1).toUpperCase();
  }
  const words = text.split(/\s+/).filter(Boolean).slice(0, 2);
  let out = '';
  for (const word of words) {
    out += word.slice(0, 1).toUpperCase();
  }
  return out || String(fallback || 'U').slice(0, 1).toUpperCase();
}

/* ------------------------------------------------------------------ */
/* Toasts                                                              */
/* ------------------------------------------------------------------ */

const TOAST_ICONS = {
  success: 'check',
  error: 'alert',
  warning: 'alert',
  info: 'info',
};

export function toast(message, type = 'info', { duration, title = '' } = {}) {
  const root = document.getElementById('toast-root');
  if (!root) {
    return null;
  }
  const safeType = Object.prototype.hasOwnProperty.call(TOAST_ICONS, type) ? type : 'info';
  const timeout = duration === undefined ? (safeType === 'error' ? 6000 : 3800) : duration;

  const el = document.createElement('div');
  el.className = `toast toast-${safeType}`;
  el.setAttribute('role', safeType === 'error' ? 'alert' : 'status');
  const titleHtml = title ? `<strong class="toast-title">${escapeHtml(title)}</strong>` : '';
  el.innerHTML = `${icon(TOAST_ICONS[safeType], 'icon toast-icon')}<div class="toast-content">${titleHtml}<span class="toast-message">${escapeHtml(message)}</span></div><button type="button" class="toast-close" aria-label="${escapeHtml(t('ui_close_notification'))}">${icon('close', 'icon icon-sm')}</button>`;

  const remove = () => {
    if (!el.isConnected) {
      return;
    }
    el.classList.add('toast-leaving');
    window.setTimeout(() => el.remove(), 180);
  };

  el.querySelector('.toast-close')?.addEventListener('click', remove);
  root.appendChild(el);

  if (timeout > 0) {
    window.setTimeout(remove, timeout);
  }
  return el;
}

/* ------------------------------------------------------------------ */
/* Portapapeles                                                        */
/* ------------------------------------------------------------------ */

export async function copyText(text, successMessage = t('toast_copied')) {
  const value = String(text ?? '');
  if (!value) {
    toast(t('toast_nothing_to_copy'), 'warning');
    return false;
  }
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(value);
    } else {
      const area = document.createElement('textarea');
      area.value = value;
      area.setAttribute('readonly', '');
      area.className = 'sr-only';
      document.body.appendChild(area);
      area.select();
      const ok = document.execCommand('copy');
      area.remove();
      if (!ok) {
        throw new Error('copy failed');
      }
    }
    toast(successMessage, 'success');
    return true;
  } catch (error) {
    toast(t('toast_copy_failed'), 'error');
    return false;
  }
}

/* ------------------------------------------------------------------ */
/* Fechas y números                                                    */
/* ------------------------------------------------------------------ */

let formatterLocale = '';
let dateTimeFormatter = null;
let dateFormatter = null;
let numberFormatter = null;
let byteFormatter = null;

function ensureFormatters() {
  const locale = currentLocale();
  if (locale === formatterLocale && dateTimeFormatter) {
    return;
  }
  formatterLocale = locale;
  dateTimeFormatter = new Intl.DateTimeFormat(locale, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
  dateFormatter = new Intl.DateTimeFormat(locale, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
  numberFormatter = new Intl.NumberFormat(locale);
  byteFormatter = new Intl.NumberFormat(locale, { maximumFractionDigits: 1 });
}

export function parseDate(value) {
  if (!value) {
    return null;
  }
  if (value instanceof Date) {
    return Number.isNaN(value.getTime()) ? null : value;
  }
  let text = String(value).trim();
  if (!text) {
    return null;
  }
  // Fechas sin zona horaria: asumir UTC (el backend envía ISO-8601 UTC).
  if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/.test(text)) {
    text = `${text.replace(' ', 'T')}Z`;
  }
  const date = new Date(text);
  return Number.isNaN(date.getTime()) ? null : date;
}

export function formatDateTime(value) {
  const date = parseDate(value);
  if (!date) {
    return '—';
  }
  ensureFormatters();
  return dateTimeFormatter.format(date);
}

export function formatDate(value) {
  const date = parseDate(value);
  if (!date) {
    return '—';
  }
  ensureFormatters();
  return dateFormatter.format(date);
}

export function formatRelative(value) {
  const date = parseDate(value);
  if (!date) {
    return '—';
  }
  const diff = Math.round((Date.now() - date.getTime()) / 1000);
  if (diff < 0) {
    const future = Math.abs(diff);
    if (future < 60) {
      return t('time_in_seconds');
    }
    if (future < 3600) {
      return t('time_in_min', { n: Math.round(future / 60) });
    }
    if (future < 86400) {
      return t('time_in_hours', { n: Math.round(future / 3600) });
    }
    return formatDateTime(value);
  }
  if (diff < 45) {
    return t('time_ago_now');
  }
  if (diff < 3600) {
    return t('time_ago_min', { n: Math.max(1, Math.round(diff / 60)) });
  }
  if (diff < 86400) {
    return t('time_ago_hours', { n: Math.max(1, Math.round(diff / 3600)) });
  }
  if (diff < 7 * 86400) {
    return t('time_ago_days', { n: Math.max(1, Math.round(diff / 86400)) });
  }
  return formatDate(value);
}

export function formatNumber(value) {
  const num = Number(value);
  if (!Number.isFinite(num)) {
    return '—';
  }
  ensureFormatters();
  return numberFormatter.format(num);
}

export function formatBytes(bytes) {
  const num = Number(bytes);
  if (!Number.isFinite(num) || num <= 0) {
    return '—';
  }
  const units = ['B', 'KB', 'MB', 'GB', 'TB'];
  let value = num;
  let index = 0;
  while (value >= 1024 && index < units.length - 1) {
    value /= 1024;
    index += 1;
  }
  ensureFormatters();
  const formatted = byteFormatter.format(value);
  return `${formatted} ${units[index]}`;
}

export function formatThreshold(seconds) {
  const num = Number(seconds);
  if (!Number.isFinite(num) || num <= 0) {
    return '—';
  }
  if (num % 60 === 0) {
    const mins = num / 60;
    return mins === 1
      ? t('ui_minutes_one', { n: formatNumber(mins) })
      : t('ui_minutes_other', { n: formatNumber(mins) });
  }
  return num === 1
    ? t('ui_seconds_one', { n: formatNumber(num) })
    : t('ui_seconds_other', { n: formatNumber(num) });
}

/* ------------------------------------------------------------------ */
/* Colores ARGB y etiquetas                                            */
/* ------------------------------------------------------------------ */

export const DEFAULT_TAG_COLOR = 4280391411; // 0xFF1E88E5

export function argbToHex(color) {
  let num = Number(color);
  if (!Number.isFinite(num)) {
    num = DEFAULT_TAG_COLOR;
  }
  const rgb = (num >>> 0) & 0xFFFFFF;
  return `#${rgb.toString(16).padStart(6, '0').toUpperCase()}`;
}

export function hexToArgb(hex) {
  const match = /^#?([0-9a-f]{6})$/i.exec(String(hex || '').trim());
  if (!match) {
    return DEFAULT_TAG_COLOR;
  }
  return ((0xFF000000 | parseInt(match[1], 16)) >>> 0);
}

// Aplica data-tag-color como variable CSS --chip-color (sin style inline en HTML).
export function hydrateTagStyles(root = document) {
  if (!root || typeof root.querySelectorAll !== 'function') {
    return;
  }
  root.querySelectorAll('[data-tag-color]').forEach((el) => {
    const color = el.getAttribute('data-tag-color');
    el.style.setProperty('--chip-color', color || '#64748B');
    el.removeAttribute('data-tag-color');
  });
}

export function tagChipsHtml(names, colorMap = {}) {
  const list = (Array.isArray(names) ? names : [])
    .map((name) => (typeof name === 'string' ? name : name && name.name ? String(name.name) : ''))
    .filter((name) => name.trim() !== '');
  if (!list.length) {
    return `<span class="text-muted">${escapeHtml(t('ab_no_tags'))}</span>`;
  }
  const chips = list.map((name) => {
    const hex = colorMap[name] || '#64748B';
    return `<span class="chip" data-tag-color="${escapeHtml(hex)}"><span class="chip-dot" aria-hidden="true"></span>${escapeHtml(name)}</span>`;
  });
  return `<span class="chips">${chips.join('')}</span>`;
}

export function normalizePeerTags(tags) {
  if (!Array.isArray(tags)) {
    if (typeof tags === 'string' && tags.trim() !== '') {
      try {
        const parsed = JSON.parse(tags);
        return normalizePeerTags(parsed);
      } catch (e) {
        return [tags.trim()];
      }
    }
    return [];
  }
  return tags
    .map((tag) => (typeof tag === 'string' ? tag : tag && typeof tag.name === 'string' ? tag.name : ''))
    .filter((tag) => tag.trim() !== '');
}

/* ------------------------------------------------------------------ */
/* Auditoría: etiquetas y tonos por acción                             */
/* ------------------------------------------------------------------ */

const ACTION_LABEL_KEYS = {
  new: 'aud_action_new',
  close: 'aud_action_close',
  connect: 'aud_action_connect',
  disconnect: 'aud_action_disconnect',
  login: 'aud_action_login',
  logout: 'aud_action_logout',
  register: 'aud_action_register',
  online: 'aud_action_online',
  offline: 'aud_action_offline',
  add: 'aud_action_add',
  update: 'aud_action_update',
  delete: 'aud_action_delete',
  remove: 'aud_action_remove',
};

export function auditActionLabel(action) {
  const key = String(action || '').trim().toLowerCase();
  if (!key) {
    return '—';
  }
  if (Object.prototype.hasOwnProperty.call(ACTION_LABEL_KEYS, key)) {
    return t(ACTION_LABEL_KEYS[key]);
  }
  return String(action);
}

export function auditActionTone(action, type = '') {
  const key = String(action || '').trim().toLowerCase();
  if (!key) {
    return 'neutral';
  }
  if (/fail|error|deny|denied|block|invalid|forbidden/.test(key)) {
    return 'danger';
  }
  if (key === 'new' || key === 'connect') {
    return 'accent';
  }
  if (key === 'close' || key === 'disconnect') {
    return 'neutral';
  }
  if (/login|register|online|create|add|success/.test(key)) {
    return 'success';
  }
  if (/delete|remove|revoke|offline|logout/.test(key)) {
    return 'neutral';
  }
  if (/update|edit|save/.test(key)) {
    return 'info';
  }
  return type === 'conn' ? 'accent' : 'info';
}

/* ------------------------------------------------------------------ */
/* Overlays: modales y drawers con focus trap                          */
/* ------------------------------------------------------------------ */

const FOCUSABLE_SELECTOR = [
  'a[href]',
  'button:not([disabled])',
  'textarea:not([disabled])',
  'input:not([disabled]):not([type="hidden"])',
  'select:not([disabled])',
  '[tabindex]:not([tabindex="-1"])',
].join(', ');

let overlayUid = 0;
const overlayStack = [];

function getFocusable(container) {
  return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter((el) => {
    if (el.hasAttribute('hidden')) {
      return false;
    }
    return el.getClientRects().length > 0;
  });
}

function onOverlayKeydown(event) {
  const top = overlayStack[overlayStack.length - 1];
  if (!top) {
    return;
  }
  if (event.key === 'Escape') {
    if (top.dismissible) {
      event.preventDefault();
      top.close('escape');
    }
    return;
  }
  if (event.key !== 'Tab') {
    return;
  }
  const focusables = getFocusable(top.panel);
  if (!focusables.length) {
    event.preventDefault();
    top.panel.focus();
    return;
  }
  const first = focusables[0];
  const last = focusables[focusables.length - 1];
  const active = document.activeElement;
  if (event.shiftKey) {
    if (active === first || !top.panel.contains(active)) {
      event.preventDefault();
      last.focus();
    }
  } else if (active === last || !top.panel.contains(active)) {
    event.preventDefault();
    first.focus();
  }
}

function registerOverlay(entry) {
  overlayStack.push(entry);
  document.body.classList.add('no-scroll');
  if (overlayStack.length === 1) {
    document.addEventListener('keydown', onOverlayKeydown, true);
  }
}

function unregisterOverlay(entry) {
  const index = overlayStack.indexOf(entry);
  if (index !== -1) {
    overlayStack.splice(index, 1);
  }
  if (!overlayStack.length) {
    document.body.classList.remove('no-scroll');
    document.removeEventListener('keydown', onOverlayKeydown, true);
  }
}

function prefersReducedMotion() {
  return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function openModal({ title = '', body = '', footer = '', size = 'md', dismissible = true, onMount = null, onClose = null } = {}) {
  const root = document.getElementById('modal-root') || document.body;
  const previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
  const titleId = `modal-title-${++overlayUid}`;

  const overlay = document.createElement('div');
  overlay.className = 'modal-overlay';

  const modal = document.createElement('div');
  modal.className = `modal modal-${size}`;
  modal.setAttribute('role', 'dialog');
  modal.setAttribute('aria-modal', 'true');
  modal.setAttribute('aria-labelledby', titleId);
  modal.tabIndex = -1;
  modal.innerHTML = `
    <div class="modal-header">
      <h2 class="modal-title" id="${titleId}">${escapeHtml(title)}</h2>
      <button type="button" class="icon-btn modal-close" data-overlay-close aria-label="${escapeHtml(t('common_close'))}">${icon('close')}</button>
    </div>
    <div class="modal-body">${typeof body === 'string' ? body : ''}</div>
    ${footer ? `<div class="modal-footer">${footer}</div>` : ''}
  `;

  if (body instanceof Node) {
    modal.querySelector('.modal-body').appendChild(body);
  }
  overlay.appendChild(modal);
  root.appendChild(overlay);

  let closed = false;
  function close(reason = 'programmatic') {
    if (closed) {
      return;
    }
    closed = true;
    unregisterOverlay(entry);
    overlay.remove();
    if (typeof onClose === 'function') {
      onClose(reason);
    }
    if (previousFocus && previousFocus.isConnected) {
      previousFocus.focus({ preventScroll: true });
    }
  }

  const entry = { overlay, panel: modal, dismissible, close };
  modal.querySelectorAll('[data-overlay-close]').forEach((btn) => {
    btn.addEventListener('click', () => close('button'));
  });
  if (dismissible) {
    overlay.addEventListener('mousedown', (event) => {
      if (event.target === overlay) {
        close('backdrop');
      }
    });
  }

  registerOverlay(entry);
  if (typeof onMount === 'function') {
    onMount(modal, close);
  }

  const preferred = modal.querySelector('[data-autofocus], [autofocus]')
    || modal.querySelector('.modal-body input:not([type="hidden"]), .modal-body select, .modal-body textarea')
    || getFocusable(modal)[0]
    || modal;
  preferred.focus({ preventScroll: true });

  if (!prefersReducedMotion()) {
    window.requestAnimationFrame(() => overlay.classList.add('is-open'));
  } else {
    overlay.classList.add('is-open');
  }

  return { el: modal, overlay, close };
}

export function openDrawer({ title = '', subtitle = '', body = '', dismissible = true, onMount = null, onClose = null, className = '' } = {}) {
  const root = document.getElementById('drawer-root') || document.getElementById('modal-root') || document.body;
  const previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
  const titleId = `drawer-title-${++overlayUid}`;

  const overlay = document.createElement('div');
  overlay.className = 'drawer-overlay';

  const drawer = document.createElement('aside');
  drawer.className = `drawer ${className}`.trim();
  drawer.setAttribute('role', 'dialog');
  drawer.setAttribute('aria-modal', 'true');
  drawer.setAttribute('aria-labelledby', titleId);
  drawer.tabIndex = -1;
  drawer.innerHTML = `
    <div class="drawer-header">
      <div class="drawer-heading">
        <h2 class="drawer-title" id="${titleId}">${escapeHtml(title)}</h2>
        <p class="drawer-subtitle"${subtitle ? '' : ' hidden'}>${escapeHtml(subtitle)}</p>
      </div>
      <button type="button" class="icon-btn" data-overlay-close aria-label="${escapeHtml(t('common_close_panel'))}">${icon('close')}</button>
    </div>
    <div class="drawer-body">${typeof body === 'string' ? body : ''}</div>
  `;

  if (body instanceof Node) {
    drawer.querySelector('.drawer-body').appendChild(body);
  }
  overlay.appendChild(drawer);
  root.appendChild(overlay);

  let closed = false;
  function close(reason = 'programmatic') {
    if (closed) {
      return;
    }
    closed = true;
    unregisterOverlay(entry);
    overlay.remove();
    if (typeof onClose === 'function') {
      onClose(reason);
    }
    if (previousFocus && previousFocus.isConnected) {
      previousFocus.focus({ preventScroll: true });
    }
  }

  const entry = { overlay, panel: drawer, dismissible, close };
  drawer.querySelectorAll('[data-overlay-close]').forEach((btn) => {
    btn.addEventListener('click', () => close('button'));
  });
  if (dismissible) {
    overlay.addEventListener('mousedown', (event) => {
      if (event.target === overlay) {
        close('backdrop');
      }
    });
  }

  registerOverlay(entry);
  if (typeof onMount === 'function') {
    onMount(drawer, close);
  }

  drawer.focus({ preventScroll: true });

  if (!prefersReducedMotion()) {
    window.requestAnimationFrame(() => overlay.classList.add('is-open'));
  } else {
    overlay.classList.add('is-open');
  }

  return {
    el: drawer,
    overlay,
    close,
    body: drawer.querySelector('.drawer-body'),
    setTitle(nextTitle, nextSubtitle) {
      const titleEl = drawer.querySelector('.drawer-title');
      if (titleEl) {
        titleEl.textContent = nextTitle;
      }
      if (nextSubtitle !== undefined) {
        const subEl = drawer.querySelector('.drawer-subtitle');
        if (subEl) {
          subEl.textContent = nextSubtitle;
          subEl.hidden = !nextSubtitle;
        }
      }
    },
  };
}

export function confirmDialog({
  title = t('ui_confirm_title'),
  message = '',
  confirmText = t('common_confirm'),
  cancelText = t('common_cancel'),
  danger = true,
} = {}) {
  return new Promise((resolve) => {
    let settled = false;
    const finish = (value) => {
      if (settled) {
        return;
      }
      settled = true;
      resolve(value);
    };

    openModal({
      title,
      size: 'sm',
      body: `<p class="confirm-message">${escapeHtml(message)}</p>`,
      footer: `<button type="button" class="btn btn-secondary" data-confirm-cancel data-autofocus>${escapeHtml(cancelText)}</button><button type="button" class="btn ${danger ? 'btn-danger' : 'btn-primary'}" data-confirm-ok>${escapeHtml(confirmText)}</button>`,
      onMount(el, close) {
        el.querySelector('[data-confirm-cancel]')?.addEventListener('click', () => {
          finish(false);
          close('cancel');
        });
        el.querySelector('[data-confirm-ok]')?.addEventListener('click', () => {
          finish(true);
          close('confirm');
        });
      },
      onClose() {
        finish(false);
      },
    });

    // El data-autofocus está en el pie; se enfoca tras montar si existe.
    const cancelBtn = document.querySelector('.modal-overlay:last-child [data-confirm-cancel]');
    if (cancelBtn) {
      cancelBtn.focus({ preventScroll: true });
    }
  });
}

/* ------------------------------------------------------------------ */
/* Paginación                                                          */
/* ------------------------------------------------------------------ */

export function paginationHtml(page, pages, total = null) {
  const current = Math.max(1, Number(page) || 1);
  const totalPages = Math.max(1, Number(pages) || 1);
  const controls = [];

  controls.push(`<button type="button" class="btn btn-secondary btn-sm pagination-btn" data-page-nav="prev"${current <= 1 ? ' disabled' : ''} aria-label="${escapeHtml(t('ui_pagination_prev_aria'))}">${icon('chevron-left', 'icon icon-sm')}<span>${escapeHtml(t('ui_pagination_prev'))}</span></button>`);

  if (totalPages <= 7) {
    for (let i = 1; i <= totalPages; i += 1) {
      controls.push(pageNumberButton(i, current));
    }
  } else {
    const start = Math.max(1, Math.min(current - 2, totalPages - 4));
    const end = Math.min(totalPages, start + 4);
    if (start > 1) {
      controls.push(pageNumberButton(1, current));
      if (start > 2) {
        controls.push('<span class="pagination-gap" aria-hidden="true">…</span>');
      }
    }
    for (let i = start; i <= end; i += 1) {
      controls.push(pageNumberButton(i, current));
    }
    if (end < totalPages) {
      if (end < totalPages - 1) {
        controls.push('<span class="pagination-gap" aria-hidden="true">…</span>');
      }
      controls.push(pageNumberButton(totalPages, current));
    }
  }

  controls.push(`<button type="button" class="btn btn-secondary btn-sm pagination-btn" data-page-nav="next"${current >= totalPages ? ' disabled' : ''} aria-label="${escapeHtml(t('ui_pagination_next_aria'))}"><span>${escapeHtml(t('ui_pagination_next'))}</span>${icon('chevron-right', 'icon icon-sm')}</button>`);

  const totalInfo = total !== null && total !== undefined && Number.isFinite(Number(total))
    ? ` · ${formatNumber(total)} ${Number(total) === 1 ? t('ui_result_one') : t('ui_result_other')}`
    : '';

  return `<nav class="pagination" aria-label="${escapeHtml(t('ui_pagination_aria'))}"><span class="pagination-info">${escapeHtml(t('ui_pagination_info', { current, pages: totalPages }))}${escapeHtml(totalInfo)}</span><div class="pagination-controls">${controls.join('')}</div></nav>`;
}

function pageNumberButton(number, current) {
  const active = number === current;
  return `<button type="button" class="btn btn-sm pagination-num ${active ? 'is-active' : 'btn-secondary'}" data-page-nav="num" data-page="${number}"${active ? ' aria-current="page"' : ''} aria-label="${escapeHtml(t('ui_pagination_page_aria', { page: number }))}">${number}</button>`;
}

// Devuelve la página destino a partir de un clic en [data-page-nav].
export function resolvePageClick(event, current, pages) {
  const btn = event.target.closest('[data-page-nav]');
  if (!btn || btn.disabled) {
    return null;
  }
  const nav = btn.getAttribute('data-page-nav');
  let next = current;
  if (nav === 'prev') {
    next = current - 1;
  } else if (nav === 'next') {
    next = current + 1;
  } else if (nav === 'num') {
    next = Number(btn.getAttribute('data-page')) || current;
  }
  next = Math.max(1, Math.min(Math.max(1, pages), next));
  return next === current ? null : next;
}
