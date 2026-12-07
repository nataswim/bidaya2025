{{--
    Site public : barre de navigation fixe en bas de l'écran, seulement sur téléphone (< 768 px).
    Accueil, Articles, Séances, Outils, Mon espace (« Connexion » pour un visiteur non connecté).
    Styles : public/css/bottom-nav.css
--}}
@php
    $pbnItems = [
        ['label' => 'Accueil', 'icon' => 'fa-house', 'route' => 'home', 'active' => ['home']],
        ['label' => 'Articles', 'icon' => 'fa-newspaper', 'route' => 'public.index', 'active' => ['public.index', 'public.show', 'public.categories.*', 'public.category']],
        ['label' => 'Séances', 'icon' => 'fa-swimmer', 'route' => 'public.workouts.index', 'active' => ['public.workouts.*']],
        ['label' => 'Outils', 'icon' => 'fa-calculator', 'route' => 'tools.index', 'active' => ['tools.*']],
        auth()->check()
            ? ['label' => 'Mon espace', 'icon' => 'fa-circle-user', 'route' => 'user.dashboard', 'active' => ['user.*']]
            : ['label' => 'Connexion', 'icon' => 'fa-right-to-bracket', 'route' => 'login', 'active' => ['login', 'register']],
    ];
@endphp

{{-- Espace réservé pour que la barre ne cache pas le bas de la page --}}
<div class="mbn-spacer d-md-none" aria-hidden="true"></div>

<nav class="mbn d-md-none" aria-label="Navigation rapide">
    @foreach ($pbnItems as $item)
        @continue(! Route::has($item['route']))
        @php $isActive = request()->routeIs(...$item['active']); @endphp
        <a href="{{ route($item['route']) }}" class="mbn-link {{ $isActive ? 'is-active' : '' }}" @if ($isActive) aria-current="page" @endif>
            <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
