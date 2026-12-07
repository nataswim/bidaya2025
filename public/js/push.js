/*
 * Notifications de l'application Nataswim (Web Push).
 *  - Application installée : petit bandeau « Activer les notifications » (une fois accepté ou refusé, il disparaît).
 *  - Page Messages de l'espace membre : boutons Activer / Désactiver sur cet appareil.
 *  - Appareil déjà abonné : l'abonnement est rattaché au membre connecté (ou redevient anonyme après déconnexion).
 */
(function () {
    const key = document.querySelector('meta[name="vapid-public-key"]')?.content;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const who = document.querySelector('meta[name="push-user"]')?.content || 'guest';
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    if (!key || !csrf || !supported) return;

    const installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const DISMISS_KEY = 'nataswim-push-dismissed';

    const toUint8 = (b64) => {
        const pad = '='.repeat((4 - b64.length % 4) % 4);
        const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
    };

    const send = (method, body) => fetch('/push/subscriptions', {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });

    const registration = () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(() => navigator.serviceWorker.ready);

    async function subscribe() {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') return false;
        const reg = await registration();
        const sub = await reg.pushManager.getSubscription()
            || await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toUint8(key) });
        const json = sub.toJSON();
        await send('POST', { endpoint: json.endpoint, keys: json.keys, contentEncoding: 'aes128gcm' });
        sessionStorage.setItem('nataswim-push-sync', who);
        return true;
    }

    async function unsubscribe() {
        const reg = await registration();
        const sub = await reg.pushManager.getSubscription();
        if (sub) {
            await send('DELETE', { endpoint: sub.endpoint });
            await sub.unsubscribe();
        }
    }

    // Rattache l'appareil déjà abonné au membre connecté (une fois par session et par compte)
    async function sync() {
        if (Notification.permission !== 'granted' || sessionStorage.getItem('nataswim-push-sync') === who) return;
        const reg = await registration();
        const sub = await reg.pushManager.getSubscription();
        if (!sub) return;
        const json = sub.toJSON();
        await send('POST', { endpoint: json.endpoint, keys: json.keys, contentEncoding: 'aes128gcm' });
        sessionStorage.setItem('nataswim-push-sync', who);
    }

    // Boutons de la page Messages
    async function panels() {
        const reg = await registration();
        const sub = await reg.pushManager.getSubscription();
        document.querySelectorAll('[data-push-panel]').forEach(panel => {
            const on = panel.querySelector('[data-push-enable]');
            const off = panel.querySelector('[data-push-disable]');
            const status = panel.querySelector('[data-push-status]');
            const render = (active) => {
                on.hidden = active || Notification.permission === 'denied';
                off.hidden = !active;
                if (Notification.permission === 'denied') {
                    status.textContent = 'Les notifications sont bloquées pour ce site : autorisez-les dans les réglages du navigateur.';
                } else if (active) {
                    status.textContent = 'Les notifications sont activées sur cet appareil.';
                }
            };
            render(!!sub && Notification.permission === 'granted');
            panel.hidden = false;
            on.addEventListener('click', async () => render(await subscribe()));
            off.addEventListener('click', async () => { await unsubscribe(); render(false); });
        });
    }

    // Bandeau dans l'application installée
    function banner() {
        if (!installed || Notification.permission !== 'default') return;
        if (Number(localStorage.getItem(DISMISS_KEY) || 0) > Date.now()) return;

        const box = document.createElement('div');
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-label', 'Notifications');
        box.style.cssText = 'position:fixed;left:12px;right:12px;bottom:calc(76px + env(safe-area-inset-bottom,0px));z-index:1040;'
            + 'background:#fff;border-radius:14px;box-shadow:0 8px 24px rgba(9,59,77,.2);padding:14px;display:flex;gap:10px;align-items:center;';
        box.innerHTML = '<i class="fas fa-bell" style="color:#0173b4;font-size:1.4rem" aria-hidden="true"></i>'
            + '<span style="flex:1;font-size:.9rem;color:#093b4d">Recevoir les nouveautés et rappels Nataswim ?</span>'
            + '<button type="button" class="btn btn-primary btn-sm" data-yes>Activer</button>'
            + '<button type="button" class="btn btn-link btn-sm text-muted" data-no>Plus tard</button>';
        document.body.appendChild(box);
        box.querySelector('[data-yes]').addEventListener('click', async () => { box.remove(); await subscribe(); });
        box.querySelector('[data-no]').addEventListener('click', () => {
            localStorage.setItem(DISMISS_KEY, String(Date.now() + 7 * 24 * 3600 * 1000)); // redemander dans 7 jours
            box.remove();
        });
    }

    window.addEventListener('load', () => {
        sync().catch(() => {});
        panels().catch(() => {});
        banner();
    });
})();
