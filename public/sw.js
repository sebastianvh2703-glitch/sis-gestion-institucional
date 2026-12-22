/* AulaCore web push worker. */
self.addEventListener('push', (event) => {
    let payload = {};
    try { payload = event.data ? event.data.json() : {}; } catch { payload = {}; }

    const title = typeof payload.title === 'string' ? payload.title : 'AulaCore';
    const body = typeof payload.body === 'string'
        ? payload.body
        : 'Tienes una nueva notificación. Abre AulaCore para consultar el detalle.';
    const requestedUrl = typeof payload.url_accion === 'string' ? payload.url_accion : '/notificaciones';
    let url = '/notificaciones';
    try {
        const candidate = new URL(requestedUrl, self.location.origin);
        if (candidate.origin === self.location.origin) url = `${candidate.pathname}${candidate.search}${candidate.hash}`;
    } catch { /* Se conserva el destino interno seguro. */ }

    event.waitUntil(self.registration.showNotification(title, {
        body,
        icon: '/icons/aulacore-192.png',
        badge: '/icons/aulacore-192.png',
        tag: payload.notification_id ? `aulacore-${payload.notification_id}` : 'aulacore-notification',
        renotify: false,
        data: { url },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const requestedUrl = event.notification.data?.url || '/notificaciones';
    let target = new URL('/notificaciones', self.location.origin);
    try {
        const candidate = new URL(requestedUrl, self.location.origin);
        if (candidate.origin === self.location.origin) target = candidate;
    } catch { /* Se mantiene la bandeja como fallback. */ }

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const existing = windows.find((client) => new URL(client.url).origin === self.location.origin);
        if (existing) {
            await existing.focus();
            if ('navigate' in existing) return existing.navigate(target.href);
            return;
        }
        return self.clients.openWindow(target.href);
    })());
});
