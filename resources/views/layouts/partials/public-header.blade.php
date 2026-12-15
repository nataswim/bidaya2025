

{{-- Navigation principale existante --}}
<nav class="navbar navbar-expand-lg" style="border-left: 20px solid var(--ns-fond);border-right: 20px solid var(--ns-fond);border-bottom: 20px solid var(--ns-ciel);border-top: 20px solid var(--ns-ciel);">
    <div class="container-lg">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
            <img src="{{ asset('assets/images/team/nataswim_app_logo_3.png') }}"
                alt="nataswim application pour tous"
                class="img-fluid"
                style="height: 80px; width: auto;">
        </a>

        {{-- Téléphone : accès au compte à côté du menu ☰ --}}
        <div class="d-flex align-items-center gap-2 ms-auto me-2 d-lg-none pm-mobile-account">
            @auth
                <a href="{{ route('user.dashboard') }}" class="pm-round pm-round--user" aria-label="Mon espace">
                    {{ mb_strtoupper(mb_substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}
                </a>
            @else
                <a href="{{ route('login') }}" class="pm-round pm-round--login" aria-label="Connexion" title="Connexion">
                    <i class="fas fa-right-to-bracket" aria-hidden="true"></i><span>Connexion</span>
                </a>
                <a href="{{ route('register') }}" class="pm-round pm-round--primary" aria-label="Créer un compte" title="Créer un compte">
                    <i class="fas fa-user-plus" aria-hidden="true"></i><span>Inscription</span>
                </a>
            @endauth
        </div>

        <!-- Toggle mobile -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Navigation principale -->
            {{-- Menu principal : chaque rubrique et ses catégories (App\Support\PublicMenu, mis à jour automatiquement) --}}
            <ul class="navbar-nav me-auto ms-lg-4 pm-nav">
                @foreach (\App\Support\PublicMenu::build() as $i => $section)
                    @php $isActive = request()->routeIs(...$section['active']); @endphp
                    <li class="nav-item pm-item {{ $section['items'] ? 'dropdown' : '' }}" style="--pm-bg: {{ $section['colors'][0] }}; --pm-fg: {{ $section['colors'][1] }};">
                            <a class="nav-link pm-link {{ $isActive ? 'active' : '' }}" href="{{ route($section['route']) }}"
                               @if ($isActive) aria-current="page" @endif>
                                <i class="fas fa-water me-1" aria-hidden="true"></i>{{ $section['label'] }}
                            </a>
                            @if ($section['items'])
                                <button type="button" class="btn pm-caret" data-bs-toggle="dropdown" data-bs-display="static"
                                        aria-expanded="false" aria-label="Catégories : {{ $section['label'] }}">
                                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                </button>
                            @endif
                        @if ($section['items'])
                            <ul class="dropdown-menu pm-menu {{ count($section['items']) > 8 ? 'pm-menu--wide' : '' }}">
                                @foreach ($section['items'] as [$name, $url])
                                    <li><a class="dropdown-item" href="{{ $url }}"><i class="far fa-folder pm-folder" aria-hidden="true"></i>{{ $name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>

            {{-- Recherche dans le menu ☰ (téléphone) ; sur ordinateur elle est dans la barre sous le menu --}}
            <div class="dropdown me-2 d-lg-none">
                <button type="button" class="btn pm-search-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Rechercher">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-2 shadow border-0 pm-search">
                    <form action="{{ route('search') }}" method="GET" role="search" class="d-flex gap-2">
                        <input type="search" name="q" class="form-control" placeholder="Rechercher sur Nataswim…" aria-label="Rechercher sur Nataswim" required minlength="2">
                        <button type="submit" class="btn btn-primary" aria-label="Lancer la recherche"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></button>
                    </form>
                </div>
            </div>

        </div>

    </div>
</nav>

{{-- Ordinateur : barre sous le menu (recherche + compte), pour que le menu tienne sur toute la largeur --}}
<div class="pm-account-bar d-none d-lg-block">
    <div class="container-lg d-flex justify-content-end align-items-center gap-2">
        {{-- Recherche --}}
        <div class="dropdown">
            <button type="button" class="btn pm-search-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Rechercher">
                <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end p-2 shadow border-0 pm-search">
                <form action="{{ route('search') }}" method="GET" role="search" class="d-flex gap-2">
                    <input type="search" name="q" class="form-control" placeholder="Rechercher sur Nataswim…" aria-label="Rechercher sur Nataswim" required minlength="2">
                    <button type="submit" class="btn btn-primary" aria-label="Lancer la recherche"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></button>
                </form>
            </div>
        </div>
            @auth
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-primary dropdown-toggle d-flex align-items-center" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center me-2" style="width: 26px; height: 26px; font-size: 13px;">
                            {{ mb_strtoupper(mb_substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}
                        </span>
                        {{ auth()->user()->first_name ?: auth()->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                        @if(auth()->user()->hasRole('admin'))
                            <li><a class="dropdown-item py-2" href="{{ route('admin.dashboard') }}"><i class="fas fa-cog text-danger me-2"></i>Administration</a></li>
                            <li><hr class="dropdown-divider"></li>
                        @endif
                        <li><a class="dropdown-item py-2" href="{{ route('user.dashboard') }}"><i class="fas fa-tachometer-alt text-dark me-2"></i>Mon tableau de bord</a></li>
                        <li><a class="dropdown-item py-2" href="{{ route('user.profile.edit') }}"><i class="fas fa-user text-info me-2"></i>Mon profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger"><i class="fas fa-sign-out-alt me-2"></i>Se déconnecter</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn pm-btn pm-btn--green"><i class="fas fa-right-to-bracket me-1" aria-hidden="true"></i>Connexion</a>
                <a href="{{ route('register') }}" class="btn pm-btn pm-btn--yellow"><i class="fas fa-user-plus me-1" aria-hidden="true"></i>Créer un compte</a>
            @endauth
    </div>
</div>


{{-- Styles du menu (directement ici : un @push depuis l'en-tête arriverait trop tard pour le <head>) --}}

<style>
    /* ========== MENU PRINCIPAL (rubriques + catégories) ========== */
    .pm-nav { gap: .15rem; align-items: center; }
    .pm-item { display: flex; align-items: center; flex-wrap: wrap; position: relative; }
    /* Chaque rubrique a sa couleur claire (--pm-bg) et sa couleur de texte (--pm-fg), définies dans App\Support\PublicMenu.
       Texte noir au repos ; couleur de la rubrique au survol, à l'ouverture du sous-menu et sur la page active. */
    .pm-item { background: var(--pm-bg); border-radius: 10px; padding-right: .1rem; }
    .pm-link { display: inline-flex !important; flex-direction: row !important; align-items: center; gap: .3rem; font-weight: 600; color: #000 !important; min-height: 50px; padding: .75rem .65rem !important; border-radius: 10px; white-space: nowrap; transition: color .15s; }
    .pm-link:hover, .pm-link:focus-visible, .pm-item:hover > .pm-link, .pm-item:has(.pm-caret.show) > .pm-link { color: var(--pm-fg) !important; text-decoration: underline; text-underline-offset: 3px; }
    .pm-link.active { color: var(--pm-fg) !important; box-shadow: inset 0 -3px 0 var(--pm-fg); }
    .pm-caret { padding: .25rem .35rem; color: #000; border: 0; font-size: .7rem; line-height: 1; border-radius: 6px; }
    .pm-item:hover > .pm-caret, .pm-link.active ~ .pm-caret { color: var(--pm-fg); }
    .pm-caret:hover, .pm-caret:focus-visible, .pm-caret.show { background: rgba(255, 255, 255, .7); color: var(--pm-fg); }
    /* Sous-menu dans la couleur de sa rubrique */
    .pm-menu { background: var(--pm-bg); border: 0; border-top: 4px solid var(--pm-fg); border-radius: 12px; box-shadow: 0 12px 28px rgba(9, 59, 77, .18); padding: .4rem; max-height: 70vh; overflow-y: auto; min-width: 230px; }
    .pm-menu .dropdown-item { border-radius: 8px; padding: .45rem .7rem; color: #1f2d3d; white-space: normal; }
    .pm-menu .dropdown-item { display: flex; align-items: baseline; }  /* le texte long reste aligné après le dossier */
    .pm-folder { color: #adb5bd; margin-right: .5rem; flex: none; }     /* dossier vide gris clair devant chaque catégorie */
    .pm-menu .dropdown-item:hover .pm-folder, .pm-menu .dropdown-item:focus .pm-folder { color: var(--pm-fg); }
    .pm-menu .dropdown-item:hover, .pm-menu .dropdown-item:focus { background: #fff; color: var(--pm-fg); }
    /* Compte : sous le menu (ordinateur) et à côté du ☰ (téléphone) */
/* Barre sous le menu : recherche + Connexion (vert) + Créer un compte (jaune) */
    .pm-account-bar { margin: 0 20px; padding: .6rem 0; background: var(--ns-fond); }
    .pm-btn { font-weight: 600; padding: .45rem 1rem; border-radius: 10px; border: 0; }
    /* Couleurs fixées ici (le thème du site redéfinit les couleurs « success » et « warning » de Bootstrap) */
    .pm-btn--green { background: var(--ns-profond); color: #fff; }
    .pm-btn--green:hover, .pm-btn--green:focus-visible { background: var(--ns-profond-fonce); color: #fff; }
    .pm-btn--yellow { background: var(--ns-ciel); color: var(--ns-encre); }
    .pm-btn--yellow:hover, .pm-btn--yellow:focus-visible { background: var(--ns-lagon); color: var(--ns-encre); }
    .pm-round { display: inline-flex; flex-direction: column; align-items: center; justify-content: center; gap: 1px; min-width: 52px; height: 46px; padding: 0 .35rem; border-radius: 12px; background: var(--ns-ecume); color: var(--ns-profond); text-decoration: none; font-size: 1.05rem; }
    .pm-round span { font-size: .6rem; font-weight: 700; line-height: 1; }
    .pm-round--login { background: var(--ns-profond); color: #fff; }
    .pm-round--primary { background: var(--ns-ciel); color: var(--ns-encre); }
    .pm-round--user { min-width: 44px; width: 44px; height: 44px; border-radius: 50%; background: var(--ns-profond); color: #fff; font-weight: 700; }
    .pm-search-btn { width: 40px; height: 40px; border-radius: 50%; color: var(--ns-profond); background: var(--ns-ecume); border: 0; }
    .pm-search { min-width: 300px; }
    .navbar-brand { flex-shrink: 0; }
    @media (min-width: 992px) {
        .pm-item { flex-wrap: nowrap; }
        .pm-caret { padding: .2rem .15rem; margin-left: -.15rem; }
        /* Ouverture au survol sur ordinateur (le bouton reste utilisable au clavier) */
        .pm-item.dropdown:hover > .pm-menu { display: block; }
        .pm-item.dropdown > .pm-menu { margin-top: 0; top: 100%; left: 0; }
        .pm-menu--wide { columns: 2; min-width: 440px; }
        .pm-menu--wide li { break-inside: avoid; }
    }
    @media (min-width: 992px) and (max-width: 1299.98px) {
        /* Écrans moyens : icônes masquées pour que tout tienne sur une ligne */
        .pm-link i { display: none; }
        .pm-link { padding: .5rem .35rem !important; font-size: .95rem; }
    }
    @media (max-width: 991.98px) {
        .pm-item { justify-content: space-between; margin-bottom: .35rem; width: 100%; }
        .pm-item > .pm-menu { flex-basis: 100%; }
        .pm-caret { padding: .6rem .9rem; font-size: .85rem; }
        .pm-menu { position: static !important; box-shadow: none; border-left: 3px solid var(--ns-ciel); border-radius: 0; margin: 0 0 .5rem .5rem; max-height: none; }
        .pm-search { min-width: 260px; }
    }
</style>


{{-- JavaScript pour les sous-menus imbriqués --}}
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Gestion des sous-menus sur desktop
        if (window.innerWidth >= 992) {
            // Ouverture au hover sur desktop
            const dropendItems = document.querySelectorAll('.dropend');

            dropendItems.forEach(function(item) {
                const submenu = item.querySelector('.dropdown-menu');

                if (submenu) {
                    item.addEventListener('mouseenter', function() {
                        submenu.classList.add('show');
                    });

                    item.addEventListener('mouseleave', function() {
                        submenu.classList.remove('show');
                    });
                }
            });
        } else {
            // Gestion des clics sur mobile pour les sous-menus
            const dropendToggles = document.querySelectorAll('.dropend > .dropdown-toggle');

            dropendToggles.forEach(function(toggle) {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    const submenu = this.nextElementSibling;

                    if (submenu && submenu.classList.contains('dropdown-menu')) {
                        // Toggle le sous-menu
                        const isVisible = submenu.style.display === 'block';

                        // Fermer tous les autres sous-menus
                        document.querySelectorAll('.dropend .dropdown-menu').forEach(function(menu) {
                            menu.style.display = 'none';
                        });

                        // Toggle le sous-menu actuel
                        submenu.style.display = isVisible ? 'none' : 'block';
                    }
                });
            });
        }
    });
</script>
@endpush