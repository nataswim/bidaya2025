{{-- Barre fine des pages d'outils : logo (accueil) + retour à la liste des outils --}}
<header class="tl-bar">
    <div class="container-lg d-flex align-items-center justify-content-between gap-2">
        <a href="{{ route('home') }}" class="tl-bar__logo" aria-label="Nataswim, retour à l'accueil">
            <img src="{{ asset('assets/images/team/nataswim_app_logo_3.png') }}" alt="Nataswim" height="44">
        </a>
        <a href="{{ route('tools.index') }}" class="tl-bar__back">
            <i class="fas fa-arrow-left" aria-hidden="true"></i><span>Tous les outils</span>
        </a>
    </div>
</header>

{{-- Styles écrits ici : un @push('styles') depuis le <body> ne serait jamais affiché --}}
<style>
    .tl-bar { background: #fff; border-bottom: 4px solid #00acc0; padding: 6px 0; }
    .tl-bar__logo img { height: 44px; width: auto; display: block; }
    .tl-bar__back {
        display: inline-flex; align-items: center; gap: .45rem;
        background: #e0f7fa; color: #006170; font-weight: 600;
        padding: .45rem .9rem; border-radius: 999px; text-decoration: none; white-space: nowrap;
    }
    .tl-bar__back:hover, .tl-bar__back:focus { background: #00acc0; color: #fff; }
</style>
