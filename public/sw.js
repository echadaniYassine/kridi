/*
 * Kridi service worker: the app keeps working without internet.
 * - /build files (CSS, JS) and fonts: from the cache first, they never change (hashed names)
 * - pages: from the network; with no network (or none within 8 seconds) the offline app
 *   (/offline) is shown at the same address, and draws that screen from this browser's copy
 * - client data is not stored here: it lives in the browser storage of the logged-in user
 */
const VERSION = 'v4';
const ASSETS = 'kridi-assets-' + VERSION;
const PAGES = 'kridi-pages';
const PATIENCE = 8000;

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        for (const key of await caches.keys()) {
            if (key.startsWith('kridi-assets-') && key !== ASSETS) await caches.delete(key);
        }
        await self.clients.claim();
    })());
});

const cacheFirst = async (request) => {
    const cache = await caches.open(ASSETS);
    const hit = await cache.match(request);
    if (hit) return hit;
    const response = await fetch(request);
    if (response.ok || response.type === 'opaque') cache.put(request, response.clone());
    return response;
};

const offlinePage = async () => (await caches.open(PAGES)).match('/offline');

const noCopy = () => new Response(
    '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Kridi</title>'
    + '<body style="font-family:sans-serif;padding:2rem;background:#0c111b;color:#fff">'
    + '<h1>Pas de connexion · لا يوجد اتصال</h1><p>Ouvrez Kridi une fois avec internet pour l’utiliser sans.</p>',
    { headers: { 'Content-Type': 'text/html; charset=utf-8' } },
);

const page = async (request) => {
    const copy = await offlinePage();
    const network = fetch(request);
    if (!copy) return network.catch(noCopy);
    const slow = new Promise((resolve) => setTimeout(() => resolve(copy.clone()), PATIENCE));
    return Promise.race([network.catch(() => copy.clone()), slow]);
};

// a page with internet asks us to keep the offline app and its CSS/JS up to date
self.addEventListener('message', (event) => {
    if (event.origin !== location.origin || event.data?.type !== 'warm') return;
    event.waitUntil((async () => {
        try {
            // marked as a background request, so Laravel doesn't take /offline as the "previous page"
            // (a form error would otherwise send the user back to it)
            const response = await fetch('/offline', { credentials: 'same-origin', redirect: 'error', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (response.ok) await (await caches.open(PAGES)).put('/offline', response);
        } catch (e) {
            // logged out or no network: keep the old copy
        }
        const assets = await caches.open(ASSETS);
        for (const url of event.data.assets || []) {
            if (!(await assets.match(url))) {
                try {
                    const response = await fetch(url);
                    if (response.ok) await assets.put(url, response);
                } catch (e) {
                    // try again next time
                }
            }
        }
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);

    if (url.origin === location.origin && url.pathname.startsWith('/build/')) {
        event.respondWith(cacheFirst(request));
    } else if (url.hostname === 'fonts.gstatic.com' || url.hostname === 'fonts.googleapis.com') {
        event.respondWith(cacheFirst(request).catch(() => new Response('', { status: 504 })));
    } else if (request.mode === 'navigate' && url.origin === location.origin && !url.pathname.startsWith('/s/') && !url.pathname.endsWith('/pdf')) {
        event.respondWith(page(request));
    }
});
