// Keep authenticated pages, attendance data, and photos on the network only.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;

    event.respondWith(fetch(event.request).catch(() => new Response(
        '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Presensi sedang offline</title><body style="font-family:system-ui;padding:32px;line-height:1.6"><h1>Tidak ada koneksi internet</h1><p>Hubungkan perangkat ke internet untuk membuka presensi.</p><button onclick="location.reload()">Coba lagi</button></body></html>',
        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' } }
    )));
});
