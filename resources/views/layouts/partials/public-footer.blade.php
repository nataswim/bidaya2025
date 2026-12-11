{{--
    Pied de page du site public (styles : public/css/footer.css).
    Pages Outils et annuaire : layouts/partials/tools-footer (simple « Retour à l'accueil »).
--}}
<footer class="nf" aria-label="Pied de page">

    {{-- Appel à l'action selon le visiteur --}}
    <div class="nf-cta">
        <div class="container-lg nf-cta__inner">
            @auth
                <p class="nf-cta__text">Bon retour{{ auth()->user()->first_name ? ', ' . auth()->user()->first_name : '' }} ! Retrouvez vos séances, carnets et progrès.</p>
                <div class="nf-cta__actions">
                    <a href="{{ route('user.dashboard') }}" class="nf-btn nf-btn--light">Mon espace</a>
                </div>
            @else
                <p class="nf-cta__text">Rejoignez Nataswim : séances, outils et suivi d'entraînement pour sportifs et entraîneurs.</p>
                <div class="nf-cta__actions">
                    <a href="{{ route('register') }}" class="nf-btn nf-btn--yellow">Créer un compte gratuit</a>
                    <a href="{{ route('pricing') }}" class="nf-btn nf-btn--ghost">Découvrir le Premium</a>
                </div>
            @endauth
        </div>
    </div>

    {{-- Contenu principal --}}
    <div class="nf-main">
        <div class="container-lg">
            <div class="row g-4">
                {{-- Présentation --}}
                <div class="col-lg-4">
                    <a href="{{ route('home') }}" class="nf-brand" aria-label="Nataswim, accueil">
                        <img src="{{ asset('assets/images/team/nataswim_app_logo_3.png') }}" alt="" width="48" height="48" loading="lazy">
                        <span>Nataswim</span>
                    </a>
                    <p class="nf-about">
                        Natation, triathlon et préparation physique : articles, séances, outils et suivi d'entraînement
                        pour sportifs et entraîneurs.
                    </p>

                    {{-- Application : bouton d'installation direct (Android / Chrome / Edge), sinon page d'explication --}}
                    <div class="nf-app" id="nfApp">
                        <strong>L'application Nataswim</strong>
                        <span>Accès rapide depuis l'écran d'accueil de votre téléphone.</span>
                        <div class="nf-app__actions">
                            <button type="button" class="nf-btn nf-btn--yellow nf-btn--sm" id="nfInstall" hidden>Installer</button>
                            <a href="{{ route('application') }}" class="nf-link-strong">Comment l'installer →</a>
                        </div>
                    </div>

                    <div class="nf-social" role="group" aria-label="Nataswim sur les réseaux sociaux">
                        @foreach (\App\Support\SocialLinks::ALL as [$name, $url, $icon])
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $name }} (nouvel onglet)" title="{{ $name }}">
                                <i class="fab {{ $icon }}" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Liens (accordéons sur téléphone) --}}
                @php
                    $nfGroups = [
                        ['nf-g1', 'Découvrir', [
                            ['Articles & dossiers', 'public.index'],
                            ['Fiches thématiques', 'public.fiches.index'],
                            ['Vidéos', 'public.videos.index'],
                            ['Séances d\'entraînement', 'public.workouts.index'],
                            ['Exercices de musculation', 'exercices.index'],
                            ['Veille & formations', 'public.catalogue.index'],
                        ]],
                        ['nf-g2', 'Outils & services', [
                            ['Outils & calculateurs', 'tools.index'],
                            ['Annuaire de liens', 'directory.index'],
                            ['Boutique', 'shop.index'],
                            ['Documents & eBooks', 'ebook.index'],
                            ['L\'application', 'application'],
                            ['Tarifs', 'pricing'],
                            ['Guide d\'utilisation', 'guide'],
                        ]],
                        ['nf-g3', 'Nataswim', [
                            ['À propos', 'about'],
                            ['Fonctionnalités', 'features'],
                            ['Contact', 'contact'],
                        ]],
                    ];
                @endphp
                @foreach ($nfGroups as [$id, $title, $links])
                    <div class="col-md-4 col-lg-{{ $loop->last ? '2' : '3' }}">
                        <nav aria-labelledby="{{ $id }}-title">
                            <h2 class="nf-title" id="{{ $id }}-title">
                                <span class="d-none d-md-inline">{{ $title }}</span>
                                <button class="nf-toggle d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $id }}" aria-expanded="false" aria-controls="{{ $id }}">
                                    {{ $title }}
                                </button>
                            </h2>
                            <ul class="nf-links collapse d-md-block" id="{{ $id }}">
                                @foreach ($links as [$label, $routeName])
                                    @if (\Illuminate\Support\Facades\Route::has($routeName))
                                        <li><a href="{{ route($routeName) }}">{{ $label }}</a></li>
                                    @endif
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Barre du bas : une seule fois les liens légaux --}}
    <div class="nf-bottom">
        <div class="container-lg nf-bottom__inner">
            <p class="mb-0">&copy; {{ date('Y') }} Nataswim. Tous droits réservés.</p>
            <nav aria-label="Informations légales">
                <ul class="nf-legal">
                    <li><a href="{{ route('legal') }}">Mentions légales</a></li>
                    <li><a href="{{ route('privacy') }}">Confidentialité</a></li>
                    <li><a href="{{ route('cookies') }}">Cookies</a></li>
                    <li><a href="{{ route('accessibility') }}">Accessibilité</a></li>
                </ul>
            </nav>
            <button type="button" class="nf-top" id="nfTop">↑ Haut de page</button>
        </div>
        <div class="container-lg">
            <p class="nf-credit">
                Site conçu et développé par
                <a href="https://mycreanet.fr/realisations-projets/" target="_blank" rel="noopener noreferrer">MyCreaNet Agency</a>
                · création de sites et d'applications web sur mesure
            </p>
        </div>
    </div>
</footer>

<script>
// Pied de page : retour en haut ; bouton « Installer » si le navigateur le permet (et pas déjà installée)
(() => {
    document.getElementById('nfTop')?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    const box = document.getElementById('nfApp'), btn = document.getElementById('nfInstall');
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (standalone && box) { box.hidden = true; return; }
    if (!btn) return;
    const show = () => { if (window.nataswimInstallPrompt) btn.hidden = false; };
    document.addEventListener('nataswim:installable', show);
    show();
    btn.addEventListener('click', async () => {
        const prompt = window.nataswimInstallPrompt;
        if (!prompt) return;
        prompt.prompt();
        try { await prompt.userChoice; } catch (e) {}
        window.nataswimInstallPrompt = null;
        btn.hidden = true;
    });
    window.addEventListener('appinstalled', () => { if (box) box.hidden = true; });
})();
</script>
