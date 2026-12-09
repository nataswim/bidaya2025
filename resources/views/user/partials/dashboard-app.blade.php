{{-- Bloc du tableau de bord membre (voir user/dashboard.blade.php) : en haut de page.
     - Application non installée : invitation à l'installer (bouton du navigateur, guide iPhone ou lien vers la page Application).
     - Application installée : réglage des notifications sur cet appareil (boutons gérés par public/js/push.js).
     Tout est caché par défaut : le script ci-dessous choisit le bloc à afficher (rien si l'appareil ne gère pas les notifications). --}}
<section id="mbr-app" class="mb-4" aria-label="Application Nataswim" hidden>

    {{-- Application non installée --}}
    <div class="card border-0 shadow-sm mbr-app-card" data-app-install hidden>
        <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-center gap-3">
            <span class="mbr-app-icon" aria-hidden="true"><i class="fas fa-mobile-screen-button"></i></span>
            <div class="flex-fill" style="min-width: 200px;">
                <h2 class="h6 fw-bold mb-1">Installez l'application Nataswim</h2>
                <p class="mb-0 small text-muted">Ouvrez Nataswim en un geste depuis votre écran d'accueil, en plein écran, et recevez les nouveautés et rappels.</p>
                <p class="mb-0 small mt-1" data-app-ios hidden>
                    Sur iPhone / iPad, dans Safari : touchez <strong>Partager</strong> ⬆️ puis <strong>« Sur l'écran d'accueil »</strong>.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary fw-semibold" data-app-install-btn hidden>Installer</button>
                <a href="{{ route('application') }}" class="btn btn-outline-primary">Comment l'installer</a>
            </div>
        </div>
    </div>

    {{-- Application installée : notifications sur cet appareil --}}
    <div data-app-notify hidden>
        <div class="card border-0 shadow-sm mbr-app-card" data-push-panel hidden>
            <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-center gap-3">
                <span class="mbr-app-icon" aria-hidden="true"><i class="fas fa-bell"></i></span>
                <div class="flex-fill" style="min-width: 200px;">
                    <h2 class="h6 fw-bold mb-1">Notifications</h2>
                    <p class="mb-0 small text-muted" data-push-status>Recevez les nouveautés et rappels Nataswim sur cet appareil, même application fermée.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary fw-semibold" data-push-enable>Activer les notifications</button>
                    <button type="button" class="btn btn-outline-secondary" data-push-disable hidden>Désactiver sur cet appareil</button>
                    <a href="{{ route('user.messages') }}" class="btn btn-link">Mes messages</a>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    (function () {
        const KEY = 'nataswim_pwa_installed'; // même clé que public/js/pwa-install.js
        const get = (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } };
        const set = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} };

        const section = document.getElementById('mbr-app');
        const installBox = document.querySelector('[data-app-install]');
        const notifyBox = document.querySelector('[data-app-notify]');
        const installBtn = document.querySelector('[data-app-install-btn]');
        if (!section || !installBox || !notifyBox) return;

        const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const installed = standalone || get(KEY) === '1';

        // Application installée : réglage des notifications (seulement si l'appareil les accepte, comme push.js)
        if (installed) {
            const pushOk = document.querySelector('meta[name="vapid-public-key"]')?.content
                && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
            if (pushOk) {
                notifyBox.hidden = false;
                section.hidden = false;
            }
            return;
        }

        // Navigateur : invitation à installer
        installBox.hidden = false;
        section.hidden = false;
        const ua = navigator.userAgent;
        const isIOS = /iPad|iPhone|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
        if (isIOS) installBox.querySelector('[data-app-ios]').hidden = false;

        const showBtn = () => { if (window.nataswimInstallPrompt) installBtn.hidden = false; };
        document.addEventListener('nataswim:installable', showBtn);
        showBtn();

        installBtn.addEventListener('click', async () => {
            const prompt = window.nataswimInstallPrompt;
            if (!prompt) return;
            prompt.prompt();
            const choice = await prompt.userChoice;
            window.nataswimInstallPrompt = null;
            installBtn.hidden = true;
            if (choice && choice.outcome === 'accepted') set(KEY, '1');
        });

        window.addEventListener('appinstalled', () => { set(KEY, '1'); installBox.hidden = true; });
    })();
</script>
@endpush
