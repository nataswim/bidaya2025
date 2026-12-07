/*
 * Service worker de l'application Nataswim (installation sur l'écran d'accueil).
 * Hors connexion : affiche /offline.html à la place d'une page qui ne se charge pas.
 * Aucune page du site n'est gardée en cache (données des comptes, contenus Premium).
 */
const VERSION = 'nataswim-v1';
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
