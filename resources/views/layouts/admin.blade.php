{{--
    Administration Nataswim : menu à gauche, barre du haut, contenu sur fond gris clair.
    Menu : App\Support\AdminMenu (filtré selon le rôle). Styles : public/css/admin-shell.css.
    Sections disponibles pour les vues : title, page-title, page-description, content, styles, scripts.
--}}
@php
    $me = auth()->user();
    $menuGroups = \App\Support\AdminMenu::build($me);
    $displayName = $me?->first_name ? trim($me->first_name . ' ' . $me->last_name) : $me?->name;
    $initials = collect(preg_split('/\s+/', (string) $displayName))->filter()->take(2)
        ->map(fn ($mot) => mb_strtoupper(mb_substr($mot, 0, 1)))->implode('') ?: '?';
    $roleLabel = $me?->hasRole('admin') ? 'Administrateur' : ($me?->hasRole('editor') ? 'Éditeur' : 'Membre');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') - Administration · {{ config('app.name') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- Éditeur Quill et sélecteur de médias --}}
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <link href="{{ asset('css/quill-advanced.css') }}" rel="stylesheet">
    <link href="{{ asset('css/media-selector.css') }}" rel="stylesheet">

    {{-- Cadre de l'administration --}}
    <link href="{{ asset('css/admin-shell.css') . '?v=' . filemtime(public_path('css/admin-shell.css')) }}" rel="stylesheet">

    @stack('styles')
</head>
<body class="adm">
    <a href="#contenu" class="visually-hidden-focusable adm-skip">Aller au contenu</a>

    <div class="adm-shell">
        {{-- Menu de gauche (volet sur mobile) --}}
        <aside class="adm-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="admSidebar" aria-labelledby="admSidebarLabel">
            <div class="adm-sidebar-head">
                <a href="{{ $me?->hasRole('admin') ? route('admin.dashboard') : route('home') }}" class="adm-logo">
                    <img src="{{ asset('assets/images/team/nataswim_app_logo_2.png') }}" alt="" width="40" height="40">
                    <span id="admSidebarLabel"><strong>{{ config('app.name') }}</strong><small>Administration</small></span>
                </a>
                <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#admSidebar" aria-label="Fermer le menu"></button>
            </div>

            <nav class="adm-nav" aria-label="Menu de l'administration">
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
                                    <a href="{{ $item['url'] }}" class="adm-nav-link {{ $item['active'] ? 'active' : '' }}"
                                       @if ($item['active']) aria-current="page" @endif>
                                        <i class="fas {{ $item['icon'] }} fa-fw" aria-hidden="true"></i>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <div class="adm-sidebar-foot">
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
                <span class="adm-area-chip"><i class="fas fa-cogs me-2" aria-hidden="true"></i>Administration</span>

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
                        <li><a class="dropdown-item" href="{{ route('admin.profile.show') }}"><i class="fas fa-user fa-fw me-2" aria-hidden="true"></i>Mon profil</a></li>
                        <li><a class="dropdown-item" href="{{ route('user.dashboard') }}"><i class="fas fa-swimmer fa-fw me-2" aria-hidden="true"></i>Espace membre</a></li>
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
                {{-- Titre de page --}}
                <div class="adm-page-head">
                    <h1 class="h3 mb-1">@yield('page-title', 'Administration')</h1>
                    <p class="text-muted mb-0">@yield('page-description', 'Gestion du contenu et des utilisateurs')</p>
                </div>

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
                <span><a href="{{ route('home') }}" target="_blank" rel="noopener">Voir le site</a></span>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="{{ asset('js/quill-advanced.js') }}"></script>
    <script src="{{ asset('js/media-selector.js') }}"></script>
    @stack('scripts')
</body>
</html>
