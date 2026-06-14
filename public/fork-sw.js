/*
 * fork-sw.js
 *
 * Minimal app-shell service worker for the fork's PWA layer. Caches only the
 * built static assets under /build/ — we deliberately do NOT cache HTML or
 * API responses to avoid serving stale financial data.
 */

const CACHE_VERSION = "ff-fork-v1";
const STATIC_HOSTS = ["/build/", "/images/"];

self.addEventListener("install", (event) => {
    self.skipWaiting();
});

self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_VERSION)
                    .map((key) => caches.delete(key)),
            ),
        ),
    );
    self.clients.claim();
});

self.addEventListener("fetch", (event) => {
    const req = event.request;
    if (req.method !== "GET") return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    const isStatic = STATIC_HOSTS.some((p) => url.pathname.includes(p));
    if (!isStatic) return;

    event.respondWith(
        caches.open(CACHE_VERSION).then(async (cache) => {
            const cached = await cache.match(req);
            const network = fetch(req)
                .then((resp) => {
                    if (resp.ok) cache.put(req, resp.clone());
                    return resp;
                })
                .catch(() => cached);
            return cached || network;
        }),
    );
});
