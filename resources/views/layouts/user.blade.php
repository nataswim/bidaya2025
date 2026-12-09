{{--
    Espace membre Nataswim : même cadre que l'administration (menu à gauche, barre du haut),
    comme l'espace adhérent de digisos.
    Menu : App\Support\MemberMenu (filtré selon le rôle). Styles : public/css/admin-shell.css.
    Bootstrap, Font Awesome et Alpine restent chargés par Vite (utilisés par les pages membres).
--}}
@php
    $me = auth()->user();
    $menuGroups = \App\Support\MemberMenu::build($me);
    $displayName = $me?->first_name ? trim($me->first_name . ' ' . $me->last_name) : $me?->name;
    $initials = collect(preg_split('/\s+/', (string) $displayName))->filter()->take(2)
        ->map(fn ($mot) => mb_strtoupper(mb_substr($mot, 0, 1)))->implode('') ?: '?';
    $roleLabel = match (true) {
        (bool) $me?->hasRole('admin') => 'Administrateur',
        (bool) $me?->hasRole('editor') => 'Éditeur',
        (bool) $me?->hasRole('user') => 'Membre Premium',
        default => 'Visiteur',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') - Espace membre · {{ config('app.name') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @include('layouts.partials.pwa-head')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/scss/app.scss', 'resources/css/icons.css', 'resources/js/app.js'])

    {{-- Cadre commun avec l'administration --}}
    <link href="{{ asset('css/admin-shell.css') . '?v=' . filemtime(public_path('css/admin-shell.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/espace-membre.css') . '?v=' . filemtime(public_path('css/espace-membre.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/bottom-nav.css') . '?v=' . filemtime(public_path('css/bottom-nav.css')) }}" rel="stylesheet">

    @stack('styles')
</head>
<body class="adm adm--membre">
    <a href="#contenu" class="visually-hidden-focusable adm-skip">Aller au contenu</a>

    <div class="adm-shell">
        {{-- Menu de gauche (volet sur mobile) --}}
        <aside class="adm-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="admSidebar" aria-labelledby="admSidebarLabel">
            <div class="adm-sidebar-head">
                <a href="{{ route('user.dashboard') }}" class="adm-logo">
                    <img src="{{ asset('assets/images/team/nataswim_app_logo_2.png') }}" alt="" width="40" height="40">
                    <span id="admSidebarLabel"><strong>{{ config('app.name') }}</strong><small>Espace membre</small></span>
                </a>
                <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#admSidebar" aria-label="Fermer le menu"></button>
            </div>

            <nav class="adm-nav" aria-label="Menu de l'espace membre">
                @foreach ($menuGroups as $group)
                    @if ($group['heading'])
                        <p class="adm-nav-heading">{{ $group['heading'] }}</p>
                    @endif
                    <ul class="adm-nav-list">
                        @foreach ($group['items'] as $item)
                            @if (isset($item['links']))
                                <li class="adm-nav-group {{ $item['active'] ? 'is-active' : '' }}">
                                    <button type="button" class="adm-nav-link adm-nav-toggle {{ $item['active'] ? '' : 'collapsed' }}"
                                            data-bs-toggle="collapse" data-bs-target="#{{ $item['id'] }}"
                                            aria-expanded="{{ $item['active'] ? 'true' : 'false' }}" aria-controls="{{ $item['id'] }}">
                                        <i class="fas {{ $item['icon'] }} fa-fw" aria-hidden="true"></i>
                                        <span>{{ $item['label'] }}</span>
                                        <i class="fas fa-chevron-right adm-nav-caret" aria-hidden="true"></i>
                                    </button>
                                    <ul class="adm-nav-sub collapse {{ $item['active'] ? 'show' : '' }}" id="{{ $item['id'] }}">
                                        @foreach ($item['links'] as $link)
                                            <li>
                                                <a href="{{ $link['url'] }}" class="adm-nav-sublink {{ $link['active'] ? 'active' : '' }}"
                                                   @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                <li>
                                    <a href="{{ $item['url'] }}" class="adm-nav-link {{ $item['active'] ? 'active' : '' }} {{ ! empty($item['locked']) ? 'is-locked' : '' }}"
                                       @if ($item['active']) aria-current="page" @endif>
                                        <i class="fas {{ $item['icon'] }} fa-fw" aria-hidden="true"></i>
                                        <span>{{ $item['label'] }}</span>
                                        {{-- Fonction Premium verrouillée pour un visiteur : le lien mène aux tarifs --}}
                                        @if (! empty($item['locked']))
                                            <span class="mbr-lock ms-auto"><i class="fas fa-lock" aria-hidden="true"></i> Premium</span>
                                            <span class="visually-hidden"> : réservé au Premium, voir les formules</span>
                                        @endif
                                        {{-- Compteur des activités de la semaine --}}
                                        @if ($item['badge'] === 'calendar')
                                            <x-calendar-badge />
                                        @endif
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <div class="adm-sidebar-foot">
                {{-- Affiché seulement quand le navigateur permet l'installation --}}
                <button type="button" class="adm-nav-link" id="pwaInstall" hidden>
                    <i class="fas fa-mobile-screen-button fa-fw" aria-hidden="true"></i><span>Installer l'application</span>
                </button>
                <a href="{{ route('home') }}" class="adm-nav-link" target="_blank" rel="noopener">
                    <i class="fas fa-globe fa-fw" aria-hidden="true"></i><span>Voir le site</span>
                </a>
            </div>
        </aside>

        <div class="adm-main">
            {{-- Barre du haut --}}
            <header class="adm-topbar">
                <button class="adm-burger d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#admSidebar" aria-controls="admSidebar" aria-label="Ouvrir le menu">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <span class="adm-area-chip"><i class="fas fa-swimmer me-2" aria-hidden="true"></i>Espace membre</span>

                {{-- Cloche : messages de Nataswim non lus --}}
                @php $unreadMessages = $me ? \App\Models\AppMessage::unreadCountFor($me) : 0; @endphp
                <a href="{{ route('user.messages') }}" class="mbr-bell" aria-label="Messages{{ $unreadMessages ? ' : ' . $unreadMessages . ' non lu(s)' : '' }}">
                    <i class="fas fa-bell" aria-hidden="true"></i>
                    @if ($unreadMessages)
                        <span class="mbr-bell-count">{{ $unreadMessages > 9 ? '9+' : $unreadMessages }}</span>
                    @endif
                </a>

                <div class="adm-topbar-right dropdown">
                    <button class="adm-account dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="adm-account-avatar" aria-hidden="true">{{ $initials }}</span>
                        <span class="adm-account-text d-none d-md-flex">
                            <strong>{{ $displayName }}</strong>
                            <small>{{ $roleLabel }}</small>
                        </span>
                        <span class="visually-hidden d-md-none">Mon compte</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header"><strong>{{ $me?->email }}</strong></li>
                        <li><a class="dropdown-item" href="{{ route('user.profile.edit') }}"><i class="fas fa-user fa-fw me-2" aria-hidden="true"></i>Mon profil</a></li>
                        @if ($me?->hasRole('admin'))
                            <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="fas fa-cog fa-fw me-2" aria-hidden="true"></i>Administration</a></li>
                        @endif
                        <li><a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="fas fa-globe fa-fw me-2" aria-hidden="true"></i>Voir le site</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-sign-out-alt fa-fw me-2" aria-hidden="true"></i>Se déconnecter</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            <main id="contenu" class="adm-content" tabindex="-1">
                {{-- Messages flash --}}
                @foreach (['success' => ['success', 'fa-check-circle'], 'error' => ['danger', 'fa-exclamation-circle'], 'warning' => ['warning', 'fa-exclamation-triangle']] as $cle => [$type, $icone])
                    @if (session($cle))
                        <div class="alert alert-{{ $type }} alert-dismissible fade show mb-4" role="{{ $type === 'success' ? 'status' : 'alert' }}">
                            <i class="fas {{ $icone }} me-2" aria-hidden="true"></i>{{ session($cle) }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    @endif
                @endforeach

                @yield('content')
            </main>

            <footer class="adm-footer">
                <span>© {{ date('Y') }} {{ config('app.name') }}</span>
                <span><a href="{{ route('home') }}" target="_blank" rel="noopener">Voir le site</a> · <a href="{{ route('guide') }}">Guide d'utilisation</a></span>
            </footer>
        </div>
    </div>

    {{-- Bouton d'installation de l'application --}}
    <script>
        (function () {
            const btn = document.getElementById('pwaInstall');
            if (!btn) return;
            const show = () => { if (window.nataswimInstallPrompt) btn.hidden = false; };
            document.addEventListener('nataswim:installable', show);
            show();
            btn.addEventListener('click', async () => {
                const prompt = window.nataswimInstallPrompt;
                if (!prompt) return;
                prompt.prompt();
                await prompt.userChoice;
                window.nataswimInstallPrompt = null;
                btn.hidden = true;
            });
        })();
    </script>

    {{-- Barre de navigation du bas sur téléphone --}}
    @include('layouts.partials.member-bottom-nav')

    {{-- Scripts : Bootstrap et Alpine chargés par @vite dans <head> --}}
    @stack('scripts')
</body>
</html>
