// Hanya menyimpan aset build berhash dan halaman offline.
// Halaman HTML, respons Inertia, dan data keuangan TIDAK PERNAH disimpan.
const CACHE = 'monevia-static-v1';
const PRECACHE = ['/offline.html', '/icons/icon-192.png'];
const MAX_ASSETS = 80;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE)
            .then((cache) => cache.addAll(PRECACHE))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('monevia-') && key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') return;

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) return;

    // Pindah halaman: selalu dari jaringan. Bila gagal (offline), tampilkan halaman offline.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));

        return;
    }

    // Aset build berhash (isinya tidak pernah berubah): cache-first.
    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(cacheFirst(request));
    }

    // Selain itu (termasuk permintaan Inertia/XHR): tidak disentuh.
});

async function cacheFirst(request) {
    const cache = await caches.open(CACHE);
    const hit = await cache.match(request);

    if (hit) return hit;

    const response = await fetch(request);

    if (response.ok) {
        cache.put(request, response.clone());
        trim(cache);
    }

    return response;
}

// Batasi jumlah aset tersimpan agar tidak menumpuk setiap kali ada deploy baru
async function trim(cache) {
    const keys = await cache.keys();
    const assets = keys.filter((key) => new URL(key.url).pathname.startsWith('/build/assets/'));

    await Promise.all(assets.slice(0, Math.max(0, assets.length - MAX_ASSETS)).map((key) => cache.delete(key)));
}