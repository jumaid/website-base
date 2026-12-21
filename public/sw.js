/*
 * Service worker shared by the storefront and admin PWAs (root scope). It shows Web Push notifications, opens their
 * link when tapped, and serves an offline page when a navigation fails. Nothing else is cached: Inertia requests and
 * assets always go to the network, so the app never shows stale data.
 */
const OFFLINE_CACHE = 'offline-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(OFFLINE_CACHE)
            .then((cache) => cache.addAll([OFFLINE_URL, '/pwa/icon-192.png']))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== OFFLINE_CACHE)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.mode !== 'navigate' || request.method !== 'GET') {
        return;
    }

    event.respondWith(
        fetch(request).catch(() =>
            caches
                .match(OFFLINE_URL)
                .then((response) => response ?? Response.error()),
        ),
    );
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = {
            title: 'New notification',
            body: event.data ? event.data.text() : '',
        };
    }

    const title = payload.title || 'New notification';
    const options = {
        body: payload.body || '',
        icon: payload.icon || '/pwa/icon-192.png',
        badge: payload.badge || '/pwa/badge-96.png',
        tag: payload.tag,
        renotify: Boolean(payload.tag),
        data: payload.data || {},
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = new URL(
        (event.notification.data && event.notification.data.url) || '/',
        self.location.origin,
    );

    event.waitUntil(
        self.clients
            .matchAll({ type: 'window', includeUncontrolled: true })
            .then((windows) => {
                const sameApp = windows.find(
                    (client) => new URL(client.url).origin === target.origin,
                );

                if (sameApp) {
                    return sameApp
                        .navigate(target.href)
                        .then((client) => (client ?? sameApp).focus());
                }

                return self.clients.openWindow(target.href);
            }),
    );
});
