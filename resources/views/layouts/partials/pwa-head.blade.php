{{-- Application installable (PWA) : manifeste, icône iPhone, couleur, service worker. À inclure dans le <head>. --}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('images/pwa/apple-touch-icon.png') }}">
<meta name="theme-color" content="#0173b4">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Nataswim">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
{{-- Notifications (Web Push) : seulement si les clés sont configurées --}}
@if (filled(config('services.webpush.public_key')))
    <meta name="vapid-public-key" content="{{ config('services.webpush.public_key') }}">
    <meta name="push-user" content="{{ auth()->id() ?? 'guest' }}">
    <script src="{{ asset('js/push.js') . '?v=' . filemtime(public_path('js/push.js')) }}" defer></script>
@endif
<script>
    // Garde l'invitation d'installation (Android, Chrome, Edge) pour le bouton « Installer l'application »
    window.nataswimInstallPrompt = null;
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        window.nataswimInstallPrompt = e;
        document.dispatchEvent(new Event('nataswim:installable'));
    });
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }
</script>
