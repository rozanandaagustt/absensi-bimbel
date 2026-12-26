/* Hanya berkas statis yang disimpan. Halaman, API, dan data siswa selalu dari server. */
const CACHE = 'ahha-v1';
const OFFLINE = 'offline.html';

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.add(OFFLINE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys()
    .then((ks) => Promise.all(ks.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

async function statis(req) {
  const cache = await caches.open(CACHE);
  const ada = await cache.match(req);
  if (ada) return ada;
  const res = await fetch(req);
  if (res.ok) {
    // Buang versi lama berkas yang sama sebelum menyimpan yang baru.
    const path = new URL(req.url).pathname;
    for (const k of await cache.keys()) if (new URL(k.url).pathname === path) await cache.delete(k);
    await cache.put(req, res.clone());
  }
  return res;
}

self.addEventListener('fetch', (e) => {
  const req = e.request;
  const url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== location.origin) return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
    return;
  }
  // Hanya aset berpenanda versi (?v=hash): isinya tidak pernah berubah.
  if (url.pathname.includes('/assets/') && url.searchParams.has('v')) e.respondWith(statis(req));
});
