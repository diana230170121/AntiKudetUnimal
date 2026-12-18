/* Service Worker AntiKudetUnimal - menerima Web Push walau web TIDAK sedang dibuka. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = { title: 'AntiKudetUnimal', body: 'Ada pembaruan baru.', url: '/notifikasi', tag: 'antikudet' };
    try {
        if (event.data) data = Object.assign(data, event.data.json());
    } catch (e) {
        if (event.data) data.body = event.data.text();
    }
    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: '/icons/icon-192.png',
            badge: '/icons/icon-192.png',
            tag: data.tag,
            renotify: false,
            data: { url: data.url || '/notifikasi' },
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const tujuan = new URL((event.notification.data && event.notification.data.url) || '/notifikasi', self.location.origin).href;
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((daftar) => {
            for (const c of daftar) {
                if ('focus' in c) { c.navigate(tujuan); return c.focus(); }
            }
            return self.clients.openWindow(tujuan);
        })
    );
});
