/* Tema: se carga de forma síncrona en <head> para evitar parpadeo. */
(function () {
  'use strict';

  var theme = null;
  try {
    theme = window.localStorage.getItem('theme');
  } catch (e) {
    theme = null;
  }

  if (theme !== 'light' && theme !== 'dark') {
    var fallback = document.documentElement.getAttribute('data-theme-default');
    if (fallback === 'light' || fallback === 'dark') {
      theme = fallback;
    } else {
      theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }
  }

  document.documentElement.setAttribute('data-theme', theme);

  var meta = document.querySelector('meta[name="theme-color"]');
  if (meta) {
    meta.setAttribute('content', theme === 'light' ? '#f3f6fb' : '#0b1220');
  }
})();
