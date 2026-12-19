// app.js — bootstrap del panel: tema, navegación móvil, búsqueda global,
// PWA (service worker + instalación), indicador offline y carga de páginas.

import { url } from './api.js';
import { toast } from './ui.js';
import { t } from './i18n.js';

const PAGE_MODULES = ['dashboard', 'devices', 'addressbook', 'groups', 'users', 'audit', 'settings'];
const THEME_COLORS = { dark: '#0b1220', light: '#f3f6fb' };

/* ------------------------------------------------------------------ */
/* Tema                                                                */
/* ------------------------------------------------------------------ */

function currentTheme() {
  return document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
}

function syncThemeControls() {
  const theme = currentTheme();
  const nextLabel = theme === 'dark' ? t('theme_to_light') : t('theme_to_dark');
  document.querySelectorAll('#theme-toggle').forEach((btn) => {
    btn.setAttribute('aria-label', nextLabel);
    btn.setAttribute('title', nextLabel);
    btn.setAttribute('aria-pressed', String(theme === 'light'));
  });
  const meta = document.querySelector('meta[name="theme-color"]');
  if (meta) {
    meta.setAttribute('content', THEME_COLORS[theme]);
  }
}

function initThemeToggle() {
  document.querySelectorAll('#theme-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = currentTheme() === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      try {
        window.localStorage.setItem('theme', next);
      } catch (error) {
        // Sin almacenamiento disponible: el cambio solo dura la sesión.
      }
      syncThemeControls();
    });
  });
  syncThemeControls();
}

/* ------------------------------------------------------------------ */
/* Indicador offline                                                   */
/* ------------------------------------------------------------------ */

function initOfflineIndicator() {
  const banner = document.getElementById('offline-banner');
  if (!banner) {
    return;
  }
  const apply = () => {
    banner.hidden = navigator.onLine;
  };
  window.addEventListener('online', () => {
    apply();
    toast(t('toast_connection_restored'), 'success');
  });
  window.addEventListener('offline', () => {
    apply();
    toast(t('toast_offline'), 'warning');
  });
  apply();
}

/* ------------------------------------------------------------------ */
/* Selector de idioma                                                  */
/* ------------------------------------------------------------------ */

function initLanguageSelector() {
  document.querySelectorAll('#lang-select').forEach((select) => {
    select.addEventListener('change', () => {
      const lang = select.value;
      if (!lang) {
        return;
      }
      try {
        const next = new URL(window.location.href);
        next.searchParams.set('lang', lang);
        window.location.assign(next.toString());
      } catch (error) {
        const separator = window.location.search ? '&' : '?';
        const base = `${window.location.pathname}${window.location.search}${separator}lang=${encodeURIComponent(lang)}`;
        window.location.assign(base);
      }
    });
  });
}

/* ------------------------------------------------------------------ */
/* Sidebar móvil                                                       */
/* ------------------------------------------------------------------ */

function initSidebar() {
  const toggle = document.getElementById('sidebar-toggle');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  if (!toggle || !sidebar) {
    return;
  }
  const mobileQuery = window.matchMedia('(max-width: 1023px)');

  const close = () => {
    sidebar.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('sidebar-open');
    if (overlay) {
      overlay.classList.remove('is-open');
      overlay.hidden = true;
    }
  };

  const open = () => {
    sidebar.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    document.body.classList.add('sidebar-open');
    if (overlay) {
      overlay.hidden = false;
      window.requestAnimationFrame(() => overlay.classList.add('is-open'));
    }
  };

  toggle.addEventListener('click', () => {
    // En escritorio el sidebar es fijo: el botón está oculto y no debe abrir el drawer.
    if (!mobileQuery.matches) {
      return;
    }

    if (sidebar.classList.contains('is-open')) {
      close();
    } else {
      open();
    }
  });

  overlay?.addEventListener('click', close);
  sidebar.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      if (mobileQuery.matches) {
        close();
      }
    });
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
      close();
      toggle.focus();
    }
  });
  const onBreakpoint = (event) => {
    if (!event.matches) {
      close();
    }
  };
  if (typeof mobileQuery.addEventListener === 'function') {
    mobileQuery.addEventListener('change', onBreakpoint);
  }
}

/* ------------------------------------------------------------------ */
/* Búsqueda global                                                     */
/* ------------------------------------------------------------------ */

function initGlobalSearch() {
  const form = document.getElementById('global-search-form');
  const input = document.getElementById('global-search-input');
  if (!form || !input) {
    return;
  }
  form.addEventListener('submit', () => {
    input.value = input.value.trim();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
      return;
    }
    const target = event.target;
    if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT' || target.isContentEditable)) {
      return;
    }
    event.preventDefault();
    input.focus();
    input.select();
  });
}

/* ------------------------------------------------------------------ */
/* Menú de usuario                                                     */
/* ------------------------------------------------------------------ */

function initUserMenu() {
  const button = document.getElementById('user-menu-btn');
  const menu = document.getElementById('user-menu');
  if (!button || !menu) {
    return;
  }
  const close = () => {
    menu.hidden = true;
    button.setAttribute('aria-expanded', 'false');
  };
  const open = () => {
    menu.hidden = false;
    button.setAttribute('aria-expanded', 'true');
    const first = menu.querySelector('a, button');
    if (first) {
      first.focus({ preventScroll: true });
    }
  };

  button.addEventListener('click', (event) => {
    event.stopPropagation();
    if (menu.hidden) {
      open();
    } else {
      close();
    }
  });
  document.addEventListener('click', (event) => {
    if (!menu.hidden && !menu.contains(event.target) && !button.contains(event.target)) {
      close();
    }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !menu.hidden) {
      close();
      button.focus();
    }
  });
  menu.querySelectorAll('a, button').forEach((item) => {
    item.addEventListener('click', close);
  });
}

/* ------------------------------------------------------------------ */
/* PWA: botón de instalación                                           */
/* ------------------------------------------------------------------ */

function initInstallPrompt() {
  const installButton = document.getElementById('install-btn');
  if (!installButton) {
    return;
  }
  const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  if (standalone) {
    installButton.hidden = true;
    return;
  }

  let deferredPrompt = null;

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredPrompt = event;
    installButton.hidden = false;
  });

  installButton.addEventListener('click', async () => {
    if (!deferredPrompt) {
      return;
    }
    installButton.disabled = true;
    deferredPrompt.prompt();
    try {
      const choice = await deferredPrompt.userChoice;
      if (choice && choice.outcome === 'accepted') {
        toast(t('pwa_installing'), 'success');
      }
    } catch (error) {
      // El usuario cerró el diálogo o el navegador lo canceló.
    }
    deferredPrompt = null;
    installButton.hidden = true;
    installButton.disabled = false;
  });

  window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    installButton.hidden = true;
    toast(t('pwa_installed'), 'success');
  });
}

/* ------------------------------------------------------------------ */
/* PWA: service worker                                                 */
/* ------------------------------------------------------------------ */

function registerServiceWorker() {
  if (!('serviceWorker' in navigator)) {
    return;
  }
  const swUrl = url('sw.js');
  let scope;
  try {
    scope = new URL('./', swUrl).href;
  } catch (error) {
    scope = undefined;
  }
  navigator.serviceWorker.register(swUrl, scope ? { scope } : undefined).catch((error) => {
    console.warn('[RustPanel] No se pudo registrar el service worker:', error);
  });
}

/* ------------------------------------------------------------------ */
/* Formularios de autenticación (login / setup)                        */
/* ------------------------------------------------------------------ */

function initAuthPages(page) {
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-target');
      const input = targetId
        ? document.getElementById(targetId)
        : btn.closest('.password-field')?.querySelector('input');
      if (!input) {
        return;
      }
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', String(show));
      btn.setAttribute('aria-label', show ? t('common_hide_password') : t('common_show_password'));
      input.focus();
    });
  });

  if (page === 'setup') {
    const password = document.getElementById('setup-password');
    const confirm = document.getElementById('setup-password-confirm');
    if (password && confirm) {
      const validate = () => {
        if (confirm.value !== password.value) {
          confirm.setCustomValidity(t('setup_password_mismatch'));
        } else {
          confirm.setCustomValidity('');
        }
      };
      password.addEventListener('input', validate);
      confirm.addEventListener('input', validate);
    }
  }

  const form = document.getElementById(page === 'setup' ? 'setup-form' : 'login-form');
  if (!form) {
    return;
  }
  form.addEventListener('submit', () => {
    const submit = form.querySelector('[type="submit"]');
    if (!submit) {
      return;
    }
    // Diferir el bloqueo para no interferir con el envío nativo del formulario.
    window.setTimeout(() => {
      submit.disabled = true;
      submit.classList.add('is-loading');
      submit.textContent = page === 'setup' ? t('setup_submitting') : t('auth_submitting');
    }, 0);
  });
}

/* ------------------------------------------------------------------ */
/* Arranque                                                            */
/* ------------------------------------------------------------------ */

async function bootstrap() {
  initLanguageSelector();
  initThemeToggle();
  initOfflineIndicator();
  initSidebar();
  initGlobalSearch();
  initUserMenu();
  initInstallPrompt();
  registerServiceWorker();

  const page = document.body.dataset.page || '';
  if (PAGE_MODULES.includes(page)) {
    try {
      const moduleUrl = new URL(`./pages/${page}.js`, import.meta.url).href;
      const module = await import(moduleUrl);
      if (typeof module.init === 'function') {
        await module.init();
      }
    } catch (error) {
      console.error(`[RustPanel] Error al iniciar la página "${page}"`, error);
      toast(t('err_page_init'), 'error');
    }
    return;
  }

  if (page === 'login' || page === 'setup') {
    initAuthPages(page);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootstrap, { once: true });
} else {
  bootstrap();
}
