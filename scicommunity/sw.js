// Service worker for SCI Community (Harjinder, Week 5)
// Makes the app installable and shows a friendly page when the local server is not running.
// Privacy: PHP pages are never stored in the cache, because they can contain personal data.

const CACHE = 'scic-static-v1';
const STATIC_FILES = [
  'offline.html',
  'icons/icon-192.png',
  'icons/icon-512.png',
  'pages/css/style.css',
  'pages/css/madan-theme.css'
];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((c) => c.addAll(STATIC_FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  // remove caches from older versions
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET' || new URL(req.url).origin !== location.origin) {
    return;   // forms (POST) and other sites go straight to the network
  }

  // Pages: always ask the server first; if it is not running, show offline.html
  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(() => caches.match('offline.html')));
    return;
  }

  // Style sheets and icons: use the saved copy, refresh it in the background
  if (/\.(css|png|svg|ico|woff2?)$/.test(new URL(req.url).pathname)) {
    event.respondWith(
      caches.match(req).then((saved) => {
        const fresh = fetch(req).then((res) => {
          if (res.ok) caches.open(CACHE).then((c) => c.put(req, res.clone()));
          return res;
        }).catch(() => saved);
        return saved || fresh;
      })
    );
  }
});
