import Pusher from 'pusher-js';
for (const root of document.querySelectorAll('[data-socket-channel]')) {
    try {
        const d = root.dataset;
        const auth = new URL(d.socketAuth, location.href);
        if (auth.origin !== location.origin) continue;
        const tls = d.socketTls === '1';
        if (location.protocol === 'https:' && !tls) continue;
        const client = new Pusher(d.socketKey, {
            cluster: 'mt1', wsHost: d.socketHost,
            wsPort: Number(d.socketPort), wssPort: Number(d.socketPort),
            forceTLS: tls, enabledTransports: ['ws', 'wss'], disableStats: true,
            channelAuthorization: { endpoint: auth.href, transport: 'ajax', headers: {'X-CSRF-TOKEN': d.csrf, 'Accept': 'application/json'} },
        });
        const refresh = () => root.dispatchEvent(new Event('notifications:changed'));
        const channel = client.subscribe(d.socketChannel);
        channel.bind('notifications.changed', refresh);
        channel.bind('pusher:subscription_succeeded', refresh);
        window.addEventListener('pagehide', () => client.disconnect());
        window.addEventListener('pageshow', e => { if (e.persisted) client.connect(); });
    } catch { /* Existing polling remains available. */ }
}
