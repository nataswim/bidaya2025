{{--
    Espace membre : barre de navigation fixe en bas de l'écran, seulement sur téléphone (< 768 px), comme dans digisos.
    Premium / éditeur / admin : Accueil, Planifier, Progrès, Compte.
    Visiteur : Accueil, Premium, Messages, Compte (les carnets sont réservés au Premium). Styles : public/css/bottom-nav.css
--}}
@php
    $mbnUser = auth()->user();
    $mbnCanPlan = $mbnUser && ($mbnUser->hasRole('user') || $mbnUser->hasRole('editor') || $mbnUser->hasRole('admin'));
    $mbnItems = [['label' => 'Accueil', 'icon' => 'fa-house', 'route' => 'user.dashboard', 'active' => ['user.dashboard']]];
    if ($mbnCanPlan) {
        $mbnItems[] = ['label' => 'Planifier', 'icon' => 'fa-calendar-plus', 'route' => 'user.calendar.index', 'active' => ['user.calendar.*']];
        $mbnItems[] = ['label' => 'Progrès', 'icon' => 'fa-chart-line', 'route' => 'user.progress', 'active' => ['user.progress']];
    } else {
        $mbnItems[] = ['label' => 'Premium', 'icon' => 'fa-crown', 'route' => 'payments.index', 'active' => ['payments.*']];
        $mbnItems[] = ['label' => 'Messages', 'icon' => 'fa-bell', 'route' => 'user.messages', 'active' => ['user.messages']];
    }
    $mbnItems[] = ['label' => 'Compte', 'icon' => 'fa-circle-user', 'route' => 'user.profile.edit', 'active' => ['user.profile.*']];
@endphp

{{-- Espace réservé pour que la barre ne cache pas le bas de la page --}}
<div class="mbn-spacer d-md-none" aria-hidden="true"></div>

<nav class="mbn d-md-none" aria-label="Navigation rapide">
    @foreach ($mbnItems as $item)
        @continue(! Route::has($item['route']))
        @php $isActive = request()->routeIs(...$item['active']); @endphp
        <a href="{{ route($item['route']) }}" class="mbn-link {{ $isActive ? 'is-active' : '' }}" @if ($isActive) aria-current="page" @endif>
            <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
