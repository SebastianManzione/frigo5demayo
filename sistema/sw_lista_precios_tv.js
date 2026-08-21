const CACHE_NAME = 'lp-tv-pwa-v4-android-fix';
const APP_SHELL = [
  './lista_precios_tv.php?hide_header=1',
  './pwa_lista_precios_tv.webmanifest',
  './img/logo.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(APP_SHELL))
      .catch(() => null)
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(
      keys
        .filter((key) => key !== CACHE_NAME)
        .map((key) => caches.delete(key))
    ))
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // No cachear datos vivos de precios/configuracion.
  if (url.pathname.includes('api_servidor.php')) return;

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          const copy = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put('./lista_precios_tv.php?hide_header=1', copy));
          return response;
        })
        .catch(async () => {
          const cachedShell = await caches.match('./lista_precios_tv.php?hide_header=1');
          if (cachedShell) return cachedShell;
          const fallback = await caches.match(request);
          if (fallback) return fallback;
          throw new Error('Offline and no cached shell available');
        })
    );
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      if (cached) return cached;

      return fetch(request).then((response) => {
        const destination = request.destination || '';
        if (response.ok && ['script', 'style', 'image', 'font', 'manifest'].includes(destination)) {
          const copy = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
        }
        return response;
      });
    })
  );
});
