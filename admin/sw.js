self.addEventListener('push', function (event) {
    var data = { title: 'La Estación del Dominó', body: 'Nueva notificación', url: '/admin/' };
    try {
        if (event.data) {
            data = Object.assign(data, event.data.json());
        }
    } catch (e) { /* usar valores por defecto */ }

    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: '/assets/logo5.png',
            badge: '/assets/logo5.png',
            data: { url: data.url },
        })
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var url = (event.notification.data && event.notification.data.url) || '/admin/';
    event.waitUntil(clients.openWindow(url));
});
