(function () {
    'use strict';

    function urlBase64ToUint8Array(base64String) {
        var padding = '='.repeat((4 - base64String.length % 4) % 4);
        var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        var rawData = window.atob(base64);
        var outputArray = new Uint8Array(rawData.length);
        for (var i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function initPush() {
        var btn = document.getElementById('btn-activar-push');
        if (!btn || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            return;
        }

        btn.classList.remove('hidden');

        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.textContent = 'Activando…';

            fetch('api/push-subscribe.php', { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (cfg) {
                    if (!cfg.ok || !cfg.enabled || !cfg.publicKey) {
                        throw new Error('Push no configurado en el servidor.');
                    }
                    return navigator.serviceWorker.register('sw.js').then(function () {
                        return Notification.requestPermission().then(function (perm) {
                            if (perm !== 'granted') throw new Error('Permiso de notificaciones denegado.');
                            return navigator.serviceWorker.ready;
                        }).then(function (reg) {
                            return reg.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: urlBase64ToUint8Array(cfg.publicKey),
                            });
                        });
                    }).then(function (subscription) {
                        return fetch('api/push-subscribe.php', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ subscription: subscription.toJSON() }),
                        });
                    });
                })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.ok) throw new Error(d.error);
                    btn.textContent = 'Alertas activas';
                    btn.classList.add('bg-black', 'text-white');
                })
                .catch(function (err) {
                    btn.disabled = false;
                    btn.textContent = 'Activar alertas';
                    console.warn('Push:', err.message);
                });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPush);
    } else {
        initPush();
    }
})();
