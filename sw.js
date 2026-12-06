// Kur'an Portalı — çevrimdışı önbellek. Sürüm değişince eski önbellek silinir.
const SURUM = 'kuran-v2';
const API_SINIR = 40; // önbellekte tutulacak en fazla API yanıtı (arama sorgusu başına bir tane)
const KABUK = [
  '/assets/tailwind.css', '/assets/app.css', '/assets/app.js', '/assets/pwa.js',
  '/manifest.webmanifest', '/icons/icon-192.png', '/icons/icon-512.png'
];

// Bir dosya eksik/erişilemezse kurulumu bozmadan atla (tek hata tüm önbelleği iptal etmesin)
self.addEventListener('install', (e) => {
  e.waitUntil(
    caches.open(SURUM)
      .then((c) => Promise.all(KABUK.map((u) => c.add(u).catch(() => {}))))
      .then(() => self.skipWaiting())
  );
});

// En eski API yanıtlarını at; sadece /api.php girdilerini sayar
function apiSinirla() {
  return caches.open(SURUM).then((c) => c.keys().then((anahtarlar) => {
    const api = anahtarlar.filter((r) => new URL(r.url).pathname === '/api.php');
    return Promise.all(api.slice(0, Math.max(0, api.length - API_SINIR)).map((r) => c.delete(r)));
  }));
}

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys().then((anahtarlar) =>
      Promise.all(anahtarlar.filter((a) => a !== SURUM).map((a) => caches.delete(a)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const istek = e.request;
  if (istek.method !== 'GET') return;
  const url = new URL(istek.url);
  if (url.origin !== self.location.origin) return;

  // Sayfa: önce ağ, çevrimdışıysa son kaydedilen sayfa
  if (istek.mode === 'navigate') {
    e.respondWith(
      fetch(istek).then((yanit) => {
        const kopya = yanit.clone();
        caches.open(SURUM).then((c) => c.put('/', kopya));
        return yanit;
      }).catch(() => caches.match('/'))
    );
    return;
  }

  // API: önce ağ, çevrimdışıysa son yanıt
  if (url.pathname === '/api.php') {
    e.respondWith(
      fetch(istek).then((yanit) => {
        if (yanit.ok) {
          caches.open(SURUM)
            .then((c) => c.put(istek, yanit.clone()))
            .then(() => apiSinirla());
        }
        return yanit;
      }).catch(() => caches.match(istek))
    );
    return;
  }

  // Statik dosyalar (ses, stil, simge): önce önbellek
  if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/icons/')) {
    e.respondWith(
      caches.match(istek).then((var_) => var_ || fetch(istek).then((yanit) => {
        if (yanit.ok) caches.open(SURUM).then((c) => c.put(istek, yanit.clone()));
        return yanit;
      }))
    );
  }
});

// Ezan vakti bildirimi: telefonun kendi bildirim sesiyle gösterilir
self.addEventListener('push', (e) => {
  let veri = { title: 'Ezan vakti', body: '', tag: 'ezan' };
  try { veri = Object.assign(veri, e.data.json()); } catch (_) {}
  e.waitUntil(self.registration.showNotification(veri.title, {
    body: veri.body,
    tag: veri.tag,
    icon: '/icons/icon-192.png',
    badge: '/icons/icon-192.png',
    renotify: true,
    vibrate: [300, 150, 300]
  }));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  e.waitUntil(self.clients.matchAll({ type: 'window' }).then((liste) => {
    for (const c of liste) { if ('focus' in c) return c.focus(); }
    return self.clients.openWindow('/');
  }));
});
