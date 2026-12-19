// sw.js — service worker de RustPanel
// - Precachea el shell básico (offline.html, CSS, JS, manifest e iconos).
// - Navegación: network-first con fallback a offline.html.
// - Estáticos: stale-while-revalidate.
// - API (/api/ y /panel/api/): siempre network-only (no se intercepta).

const CACHE_NAME = 'rustpanel-v5';

// Rutas relativas a la ubicación del SW (funciona en subcarpetas).
const SHELL_ASSETS = [
  './offline.html',
  './manifest.webmanifest',
  './favicon.svg',
  './assets/icons/icon-192.png',
  './assets/icons/icon-512.png',
  './assets/icons/maskable-512.png',
  './assets/css/app.css',
  './assets/js/app.js',
  './assets/js/theme.js',
  './assets/js/api.js',
  './assets/js/i18n.js',
  './assets/js/ui.js',
  './assets/js/pages/dashboard.js',
  './assets/js/pages/devices.js',
  './assets/js/pages/addressbook.js',
  './assets/js/pages/groups.js',
  './assets/js/pages/users.js',
  './assets/js/pages/audit.js',
  './assets/js/pages/settings.js',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(SHELL_ASSETS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

function isApiRequest(url) {
  const scopePath = new URL(self.registration.scope).pathname;
  const path = url.pathname;
  return path.startsWith('/api/')
    || path.startsWith('/panel/api/')
    || path.startsWith(`${scopePath}api/`)
    || path.startsWith(`${scopePath}panel/api/`);
}

self.addEventListener('fetch', (event) => {
  const request = event.request;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  // La API siempre va directa a la red (nunca se cachea ni se sirve de caché).
  if (isApiRequest(url)) {
    return;
  }

  // Navegación: network-first con fallback a offline.html.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const cache = await caches.open(CACHE_NAME);
        const offline = await cache.match('./offline.html');
        if (offline) {
          return offline;
        }
        return new Response('Sin conexión', {
          status: 503,
          headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
      })
    );
    return;
  }

  // Estáticos: stale-while-revalidate.
  event.respondWith((async () => {
    const cache = await caches.open(CACHE_NAME);
    const cached = await cache.match(request);

    const networkFetch = fetch(request)
      .then((response) => {
        if (response && response.ok && response.type === 'basic') {
          cache.put(request, response.clone());
        }
        return response;
      })
      .catch(() => null);

    if (cached) {
      networkFetch.catch(() => {});
      return cached;
    }

    const fresh = await networkFetch;
    if (fresh) {
      return fresh;
    }
    return new Response('', {
      status: 504,
      statusText: 'Sin conexión',
    });
  })());
});
