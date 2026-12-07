/*
 * Service worker de l'application Nataswim (installation sur l'écran d'accueil).
 * Hors connexion : affiche /offline.html à la place d'une page qui ne se charge pas.
 * Aucune page du site n'est gardée en cache (données des comptes, contenus Premium).
 * Notifications : affichage des messages envoyés par Nataswim et ouverture du lien au clic.
 */
const VERSION = 'nataswim-v2';
const PRECACHE = ['/offline.html', '/images/pwa/icon-192.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    // Seulement la navigation entre pages : le reste passe directement par le réseau
    if (req.method !== 'GET' || req.mode !== 'navigate') {
        return;
    }
    event.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
});

// Notification reçue : affichage
self.addEventListener('push', (event) => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data ? event.data.text() : '' }; }

    event.waitUntil(self.registration.showNotification(data.title || 'Nataswim', {
        body: data.body || '',
        icon: data.icon || '/images/pwa/icon-192.png',
        badge: data.badge || '/images/pwa/icon-192.png',
        tag: data.tag || 'nataswim',
        data: { url: data.url || '/' },
    }));
});

// Clic sur la notification : ouvre (ou réutilise) une fenêtre sur le lien
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/';

    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
        for (const win of windows) {
            if ('focus' in win && 'navigate' in win) {
                return win.navigate(url).then((w) => (w || win).focus());
            }
        }
        return self.clients.openWindow(url);
    }));
});
