const CACHE_NAME = 'teich-skimmer-v1.1.2';
const APP_SHELL = ['./', 'src/style.css', 'src/script.js', 'manifest.json'];

self.addEventListener('install', event => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(APP_SHELL))
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))))
            .then(() => clients.claim())
    );
});

self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') {
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then(response => {
                if (response.ok && new URL(event.request.url).origin === self.location.origin) {
                    const copy = response.clone();
                    caches.open(CACHE_NAME)
                        .then(cache => cache.put(event.request, copy))
                        .catch(() => {});
                }
                return response;
            })
            .catch(() =>
                caches.match(event.request, {ignoreSearch: true})
                    .then(cached => cached || caches.match('./', {ignoreSearch: true}))
            )
    );
});
