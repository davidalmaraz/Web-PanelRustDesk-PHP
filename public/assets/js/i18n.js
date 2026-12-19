// i18n.js — puente entre los textos de Panel.php (window.RP_I18N) y el JS del panel.

export function currentLocale() {
  const raw = (document.documentElement.lang || 'es').trim().toLowerCase();
  return raw || 'es';
}

export function t(key, params = {}) {
  const dict = window.RP_I18N && typeof window.RP_I18N === 'object' ? window.RP_I18N : {};
  if (!key || !Object.prototype.hasOwnProperty.call(dict, key)) {
    return String(key ?? '');
  }
  const raw = dict[key];
  if (typeof raw !== 'string') {
    return String(key);
  }
  if (!params || typeof params !== 'object') {
    return raw;
  }
  return raw.replace(/\{(\w+)\}/g, (match, name) => (
    Object.prototype.hasOwnProperty.call(params, name) ? String(params[name]) : match
  ));
}
