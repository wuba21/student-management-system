import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const config = window.realtimeNotificationConfig;

if (config && config.enabled && config.key && config.userId) {
    const port = Number(config.port);

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: config.key,
        wsHost: config.host,
        wsPort: port,
        wssPort: port,
        forceTLS: config.scheme === 'https',
        enabledTransports: config.scheme === 'https' ? ['wss'] : ['ws', 'wss'],
        authEndpoint: config.authEndpoint,
        csrfToken: config.csrfToken
    });

    window.Echo.private('App.User.' + config.userId).notification(function (notification) {
        window.dispatchEvent(new CustomEvent('app:notifications-changed', { detail: notification }));

        if (window.toastr && notification && notification.msg_text) {
            const level = ['success', 'info', 'warning', 'error'].includes(notification.msg_type)
                ? notification.msg_type
                : 'info';
            window.toastr[level](notification.msg_text);
        }
    });
}
