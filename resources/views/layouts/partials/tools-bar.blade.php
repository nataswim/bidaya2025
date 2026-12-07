{{-- Barre fine des pages d'outils (noir et jaune) : logo (accueil) + retour à la liste des outils --}}
<header class="tl-bar">
    <div class="container-lg d-flex align-items-center justify-content-between gap-2">
        <a href="{{ route('home') }}" class="tl-bar__logo" aria-label="Nataswim, retour à l'accueil">
            <img src="{{ asset('assets/images/team/nataswim_app_logo_3.png') }}" alt="Nataswim" height="44">
        </a>
        @unless (request()->routeIs('tools.index'))
            <a href="{{ route('tools.index') }}" class="tl-bar__back">
                <i class="fas fa-arrow-left" aria-hidden="true"></i><span>Tous les outils</span>
            </a>
        @endunless
    </div>
</header>

{{-- Styles écrits ici : un @push('styles') depuis le <body> ne serait jamais affiché --}}
<style>
    .tl-bar { background: #000; border-bottom: 4px solid #FDE100; padding: 6px 0; }
    .tl-bar__logo { background: #fff; border-radius: 8px; padding: 2px 8px; display: inline-block; }
    .tl-bar__logo img { height: 40px; width: auto; display: block; }
    .tl-bar__back {
        display: inline-flex; align-items: center; gap: .45rem;
        background: #FDE100; color: #000; font-weight: 700;
        padding: .45rem .9rem; border-radius: 999px; text-decoration: none; white-space: nowrap;
    }
    .tl-bar__back:hover, .tl-bar__back:focus { background: #fff; color: #000; }
</style>
