const CACHE_NAME = 'taskflow-cache-v1';

const ASSETS_TO_CACHE = [
    '/mon-app/frontend/accueil.html',
    '/mon-app/frontend/connexion.html',
    '/mon-app/frontend/inscription.html',
    '/mon-app/frontend/css/accueil.css',
    '/mon-app/frontend/css/style.css',
    '/mon-app/frontend/logo/logo.jpg'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(ASSETS_TO_CACHE))
            .catch((err) => console.warn('Cache install échoué :', err))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);

    if (url.pathname.includes('/backend/api/')) return;

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                const copy = response.clone();
                caches.open(CACHE_NAME).then((cache) => {
                    cache.put(event.request, copy);
                });
                return response;
            })
            .catch(() => caches.match(event.request))
    );
});

self.addEventListener('push', (event) => {
    let data = {
        title: 'TaskFlow',
        body: 'Nouvelle notification',
        url: '/mon-app/frontend/accueil.html'
    };

    if (event.data) {
        try {
            data = { ...data, ...event.data.json() };
        } catch (e) {
            data.body = event.data.text();
        }
    }

    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: '/mon-app/frontend/logo/logo.jpg',
            badge: '/mon-app/frontend/logo/logo.jpg',
            tag: 'taskflow-rappel',
            data: { url: data.url || '/mon-app/frontend/accueil.html' }
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = event.notification.data?.url || '/mon-app/frontend/accueil.html';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientsArr) => {
            for (const client of clientsArr) {
                if (client.url.includes('/mon-app/frontend/') && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(url);
            }
        })
    );
});