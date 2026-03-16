// ============================================================
// LINGZ BARBERCUT — Service Worker
// Base: /lingzbarber/
// ============================================================

const CACHE_NAME = 'lingzbarber-v1';

const STATIC_ASSETS = [
  '/lingzbarber/',
  '/lingzbarber/index.php',
  '/lingzbarber/reservation.php',
  '/lingzbarber/offline.html',
];

// ── INSTALL ──────────────────────────────────────────────────
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        return Promise.allSettled(
          STATIC_ASSETS.map(url => cache.add(url).catch(() => {}))
        );
      })
      .then(() => self.skipWaiting())
  );
});

// ── ACTIVATE ─────────────────────────────────────────────────
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

// ── FETCH ────────────────────────────────────────────────────
self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);

  // API → réseau uniquement, jamais de cache
  if (url.pathname.startsWith('/lingzbarber/api/')) {
    event.respondWith(
      fetch(event.request).catch(() =>
        new Response(JSON.stringify({ success: false, message: 'Pas de connexion internet.' }),
          { headers: { 'Content-Type': 'application/json' } })
      )
    );
    return;
  }

  // Admin → réseau uniquement
  if (url.pathname.startsWith('/lingzbarber/admin/')) {
    event.respondWith(fetch(event.request).catch(() => caches.match('/lingzbarber/offline.html')));
    return;
  }

  // Tout le reste → réseau en priorité, fallback cache puis offline
  event.respondWith(
    fetch(event.request)
      .then(response => {
        // Mettre en cache les réponses OK
        if (response && response.status === 200 && event.request.method === 'GET') {
          const clone = response.clone();
          caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
        }
        return response;
      })
      .catch(() =>
        caches.match(event.request)
          .then(cached => cached || caches.match('/lingzbarber/offline.html'))
      )
  );
});
