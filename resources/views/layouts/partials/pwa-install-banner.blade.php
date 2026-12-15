{{--
    Bandeau « Installer l'application » (site public, pages d'outils comprises).
    Affiché par public/js/pwa-install.js après 30 secondes passées sur le site (cumulées d'une page à l'autre) :
    - Android / Chrome / Edge : bouton « Installer » = fenêtre d'installation du navigateur ;
    - iPhone / iPad : mini-guide en 2 étapes (Partager, puis « Sur l'écran d'accueil ») ;
    - jamais si l'application est installée ou ouverte depuis son icône ; « Plus tard » = pas avant 1 jour.
--}}
<div id="pwaBanner" class="pwa-banner" role="region" aria-label="Installer l'application Nataswim" hidden>
    <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" class="pwa-banner__icon" width="48" height="48">
    <div class="pwa-banner__body">
        <strong class="pwa-banner__title">Installez l'application Nataswim</strong>

        {{-- Android, Chrome, Edge --}}
        <p class="pwa-banner__text" data-pwa="prompt">Accès rapide depuis votre écran d'accueil, en plein écran, sans passer par le navigateur.</p>

        {{-- iPhone / iPad (Safari) --}}
        <ol class="pwa-banner__steps" data-pwa="ios" hidden>
            <li>Appuyez sur <strong>Partager</strong> <span class="pwa-banner__share" aria-hidden="true">⬆️</span> en bas de Safari</li>
            <li>Choisissez <strong>« Sur l'écran d'accueil »</strong></li>
        </ol>

        <div class="pwa-banner__actions">
            <button type="button" class="pwa-banner__btn pwa-banner__btn--install" data-pwa="install">Installer</button>
            <button type="button" class="pwa-banner__btn pwa-banner__btn--later" data-pwa="later">Plus tard</button>
        </div>
    </div>
</div>

{{-- Styles écrits ici : un @push('styles') depuis le <body> ne serait jamais affiché --}}
<style>
    .pwa-banner {
        position: fixed; left: 50%; transform: translateX(-50%); z-index: 10000; /* au-dessus du bouton de partage */
        bottom: 16px; width: calc(100% - 24px); max-width: 520px;
        display: flex; gap: .85rem; align-items: flex-start;
        background: #fff; color: #1f2d3d; border-radius: 14px; padding: .9rem 1rem;
        border-top: 4px solid var(--ns-ciel); box-shadow: 0 10px 30px rgba(9, 59, 77, .25);
    }
    .pwa-banner[hidden] { display: none; }
    .pwa-banner__icon { width: 48px; height: 48px; border-radius: 12px; flex: none; }
    .pwa-banner__body { flex: 1; min-width: 0; }
    .pwa-banner__title { display: block; font-size: 1rem; margin-bottom: .2rem; color: var(--ns-encre); }
    .pwa-banner__text { font-size: .88rem; margin: 0 0 .6rem; color: #4a5a66; }
    .pwa-banner__steps { font-size: .88rem; margin: 0 0 .6rem; padding-left: 1.2rem; color: #1f2d3d; }
    .pwa-banner__steps li { margin-bottom: .15rem; }
    .pwa-banner__actions { display: flex; gap: .5rem; flex-wrap: wrap; }
    .pwa-banner__btn { border: 0; border-radius: 10px; padding: .5rem 1rem; font-weight: 700; font-size: .9rem; cursor: pointer; }
    .pwa-banner__btn--install { background: var(--ns-profond); color: #fff; }
    .pwa-banner__btn--install:hover, .pwa-banner__btn--install:focus-visible { background: var(--ns-profond-fonce); }
    .pwa-banner__btn--later { background: #eef3f6; color: #33475b; }
    .pwa-banner__btn--later:hover, .pwa-banner__btn--later:focus-visible { background: #dde7ed; }
    /* Téléphone : au-dessus de la barre du bas */
    @media (max-width: 767.98px) {
        .pwa-banner { bottom: calc(72px + env(safe-area-inset-bottom, 0px)); }
    }
    @media print { .pwa-banner { display: none !important; } }
</style>

<script src="{{ asset('js/pwa-install.js') . '?v=' . filemtime(public_path('js/pwa-install.js')) }}" defer></script>
