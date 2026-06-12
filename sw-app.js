const CACHE_NAME = 'vestranuvia-app-v1';
const SHELL_ASSETS = [
    '/app.html',
    '/public/img/vn-symbol.png',
    '/public/img/vn-full-logo.png'
];

// Install: cache the app shell
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(SHELL_ASSETS))
    );
    self.skipWaiting();
});

// Activate: clean old caches
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
        )
    );
    self.clients.claim();
});

// Fetch: serve app shell from cache, everything else goes to network
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    // Only cache the app shell page itself
    if (url.pathname === '/app.html' || url.pathname === '/app') {
        event.respondWith(
            caches.match('/app.html').then(cached => cached || fetch(event.request))
        );
        return;
    }

    // All other requests (the iframe content) go straight to network
    event.respondWith(fetch(event.request));
});
