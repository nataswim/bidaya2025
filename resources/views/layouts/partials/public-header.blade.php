

{{-- Navigation principale existante --}}
<nav class="navbar navbar-expand-lg" style="border-left: 20px solid #f9f5f4;border-right: 20px solid #f9f5f4;border-bottom: 20px solid #00acc0;border-top: 20px solid #00acc0;">
    <div class="container-lg">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
            <img src="{{ asset('assets/images/team/nataswim_app_logo_3.png') }}"
                alt="nataswim application pour tous"
                class="img-fluid"
                style="height: 80px; width: auto;">
        </a>

        <!-- Toggle mobile -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Navigation principale -->
            {{-- Menu principal : chaque rubrique et ses catégories (App\Support\PublicMenu, mis à jour automatiquement) --}}
            <ul class="navbar-nav me-auto ms-lg-4 pm-nav">
                @foreach (\App\Support\PublicMenu::build() as $i => $section)
                    @php $isActive = request()->routeIs(...$section['active']); @endphp
                    <li class="nav-item pm-item {{ $section['items'] ? 'dropdown' : '' }}">
                            <a class="nav-link pm-link {{ $isActive ? 'active' : '' }}" href="{{ route($section['route']) }}"
                               @if ($isActive) aria-current="page" @endif>
                                <i class="fas {{ $section['icon'] }} me-1" aria-hidden="true"></i>{{ $section['label'] }}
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
                                    <li><a class="dropdown-item" href="{{ $url }}">{{ $name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>

            {{-- Recherche --}}
            <div class="dropdown me-2">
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

            <!-- Section utilisateur -->
            <div class="d-flex align-items-center">
                @auth
                <div class="dropdown">
                    <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center"
                        type="button"
                        id="userDropdown"
                        data-bs-toggle="dropdown">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2"
                            style="width: 32px; height: 32px; font-size: 14px;">
                            {{ substr(auth()->user()->name, 0, 1) }}
                        </div>
                        <span class="d-none d-md-inline">{{ auth()->user()->first_name ?: auth()->user()->name }}</span>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                        @if(auth()->user()->hasRole('admin'))
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('admin.dashboard') }}">
                                <i class="fas fa-cog text-danger me-2"></i>Administration
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        @endif
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('user.dashboard') }}">
                                <i class="fas fa-tachometer-alt text-dark me-2"></i>Mon tableau de bord
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('user.profile.edit') }}">
                                <i class="fas fa-user text-info me-2"></i>Mon profil
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="fas fa-sign-out-alt me-2"></i>Se déconnecter
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                @else
                <div class="d-flex gap-2">
                    <a href="{{ route('login') }}" class="btn btn-sm btn-success d-flex align-items-center px-2 text-white">
                        <i class="fas fa-user-plus"></i> Connexion
                    </a>

                </div>
                @endauth
            </div>
        </div>
    </div>
</nav>

{{-- Styles du menu (directement ici : un @push depuis l'en-tête arriverait trop tard pour le <head>) --}}

<style>
    /* ========== MENU PRINCIPAL (rubriques + catégories) ========== */
    .pm-nav { gap: .15rem; align-items: center; }
    .pm-item { display: flex; align-items: center; flex-wrap: wrap; position: relative; }
    .pm-link { display: inline-flex !important; flex-direction: row !important; align-items: center; gap: .3rem; font-weight: 600; color: #0173b4 !important; padding: .5rem .45rem !important; border-radius: 8px; white-space: nowrap; }
    .pm-link:hover, .pm-link:focus-visible { background: #eaf5fb; }
    .pm-link.active { background: #0173b4; color: #fff !important; }
    .pm-caret { padding: .25rem .35rem; color: #0173b4; border: 0; font-size: .7rem; line-height: 1; }
    .pm-caret:hover, .pm-caret:focus-visible, .pm-caret.show { color: #093b4d; background: #eaf5fb; }
    .pm-menu { border: 0; border-radius: 12px; box-shadow: 0 12px 28px rgba(9, 59, 77, .18); padding: .4rem; max-height: 70vh; overflow-y: auto; min-width: 230px; }
    .pm-menu .dropdown-item { border-radius: 8px; padding: .45rem .7rem; color: #093b4d; white-space: normal; }
    .pm-menu .dropdown-item:hover, .pm-menu .dropdown-item:focus { background: #eaf5fb; color: #0173b4; }
    .pm-search-btn { width: 40px; height: 40px; border-radius: 50%; color: #0173b4; background: #eaf5fb; border: 0; }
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
        .pm-item { justify-content: space-between; }
        .pm-item > .pm-menu { flex-basis: 100%; }
        .pm-caret { padding: .6rem .9rem; font-size: .85rem; }
        .pm-menu { position: static !important; box-shadow: none; border-left: 3px solid #00acc0; border-radius: 0; margin: 0 0 .5rem .5rem; max-height: none; }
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