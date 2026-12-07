@extends('layouts.public')

@section('title', 'Fonctionnalités')
@section('meta_description', 'Les fonctionnalités de Nataswim : apprendre (articles, fiches, vidéos, formations), s\'entraîner (séances, exercices, plans) et progresser (planification, statistiques, carnets, application).')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/guide.css') . '?v=' . filemtime(public_path('css/guide.css')) }}">
<style>
    /* Compléments propres à la page Fonctionnalités */
    .ft-stat { text-align: center; padding: 1rem .5rem; }
    .ft-stat strong { display: block; font-size: clamp(1.6rem, 4vw, 2.4rem); font-weight: 800; color: var(--gd-primary); line-height: 1.1; }
    .ft-stat span { font-size: .9rem; color: #4d6472; }
    .ft-pillar { border-radius: 20px; background: #fff; border: 1px solid var(--gd-line); padding: 1.75rem; height: 100%; display: flex; flex-direction: column; }
    .ft-pillar-head { display: flex; align-items: center; gap: .8rem; margin-bottom: 1rem; }
    .ft-pillar-head .gd-icon { margin-bottom: 0; }
    .ft-pillar ul { list-style: none; padding: 0; margin: 0 0 1rem; }
    .ft-pillar li { display: flex; gap: .7rem; padding: .55rem 0; border-top: 1px solid var(--gd-line); }
    .ft-pillar li:first-child { border-top: 0; }
    .ft-pillar li i { color: var(--gd-aqua); margin-top: .25rem; width: 18px; text-align: center; }
    .ft-pillar li a { color: var(--gd-dark); font-weight: 600; text-decoration: none; }
    .ft-pillar li a:hover { color: var(--gd-primary); }
    .ft-pillar li small { display: block; color: #5f7482; }
    .ft-quote { background: #fff; border: 1px solid var(--gd-line); border-radius: 18px; padding: 1.5rem; height: 100%; display: flex; flex-direction: column; }
    .ft-quote blockquote { font-style: italic; color: #33505f; flex: 1; }
    .ft-avatar { width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, var(--gd-primary), var(--gd-aqua)); color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; }
    .ft-tool { display: flex; align-items: center; gap: .8rem; background: #fff; border: 1px solid var(--gd-line); border-radius: 14px; padding: .9rem 1rem; color: var(--gd-dark); text-decoration: none; height: 100%; transition: transform .2s ease, box-shadow .2s ease; }
    .ft-tool:hover, .ft-tool:focus-visible { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(1, 115, 180, .14); color: var(--gd-dark); }
    .ft-tool i { font-size: 1.3rem; color: var(--gd-primary); width: 28px; text-align: center; }
    .ft-final { background: linear-gradient(135deg, var(--gd-primary), var(--gd-deep)); color: #fff; border-radius: 24px; padding: 2.5rem 1.5rem; text-align: center; }
    .ft-final .btn-light { color: var(--gd-primary); font-weight: 700; }
</style>
@endpush

@section('content')
@php
    // Compteurs fournis par SiteStatsService ; formules depuis config/stripe.php
    $plans = config('stripe.plans');
    $stats = array_filter([
        ['value' => $workoutsCount ?? 0, 'label' => 'séances prêtes'],
        ['value' => $exercicesCount ?? 0, 'label' => 'exercices'],
        ['value' => $fichesPublishedCount ?? ($fichesCount ?? 0), 'label' => 'fiches techniques'],
        ['value' => $totalDownloads ?? 0, 'label' => 'documents à télécharger'],
    ], fn ($s) => $s['value'] > 0);
@endphp
<div class="gd">

    {{-- En-tête --}}
    <header class="gd-hero">
        <div class="container-lg">
            <span class="gd-chip mb-3"><i class="fas fa-water" aria-hidden="true"></i>Natation · Triathlon · Préparation physique</span>
            <h1 class="mb-3">Fonctionnalités</h1>
            <p class="lead mb-4">Des fonctionnalités conçues spécifiquement pour améliorer vos performances et vous aider à atteindre vos objectifs.</p>
            <div class="d-flex flex-wrap gap-2">
                @auth
                    <a href="{{ route('user.dashboard') }}" class="btn btn-light btn-lg"><i class="fas fa-circle-user me-2" aria-hidden="true"></i>Ouvrir mon espace</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-light btn-lg"><i class="fas fa-user-plus me-2" aria-hidden="true"></i>Créer mon compte</a>
                @endauth
                <a href="#outils" class="btn btn-outline-light btn-lg"><i class="fas fa-calculator me-2" aria-hidden="true"></i>Essayer un outil gratuit</a>
            </div>
        </div>
    </header>

    {{-- Chiffres clés (contenus réellement publiés) --}}
    @if ($stats)
        <section class="bg-white border-bottom" aria-label="Chiffres clés">
            <div class="container-lg">
                <div class="row">
                    @foreach ($stats as $stat)
                        <div class="col-6 col-md-3 ft-stat">
                            <strong>{{ number_format($stat['value'], 0, ',', ' ') }}</strong>
                            <span>{{ $stat['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 3 piliers --}}
    <section class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Tout au même endroit</span>
            <h2 class="mb-2">Apprendre, s'entraîner, progresser</h2>
            <p class="text-muted mb-4">Nataswim réunit les contenus d'un centre de formation et les outils de suivi d'un carnet d'entraînement.</p>
            <div class="row g-4">
                @foreach ([
                    ['fa-graduation-cap', 'Apprendre', 'Comprendre la technique et la physiologie.', [
                        ['fa-newspaper', 'Articles', 'Dossiers natation, triathlon, santé', 'public.index'],
                        ['fa-file-alt', 'Fiches techniques', 'Technique de nage, éducatifs, pédagogie', 'public.fiches.index'],
                        ['fa-video', 'Vidéos', 'Démonstrations et analyses de mouvements', 'public.videos.index'],
                        ['fa-layer-group', 'Catalogue de formation', 'Parcours en sections, modules et unités', 'public.catalogue.index'],
                    ]],
                    ['fa-person-swimming', 'S\'entraîner', 'Des contenus prêts à l\'emploi, au bord du bassin.', [
                        ['fa-list-ol', 'Séances', 'Par niveau, objectif et discipline', 'public.workouts.index'],
                        ['fa-dumbbell', 'Exercices', 'Musculation et préparation physique', 'exercices.index'],
                        ['fa-route', 'Plans d\'entraînement', 'Programmes en cycles et séances', 'user.training.index'],
                        ['fa-download', 'Documents & eBooks', 'Guides, plans et supports à télécharger', 'ebook.index'],
                    ]],
                    ['fa-chart-line', 'Progresser', 'Planifier, mesurer, s\'améliorer.', [
                        ['fa-calendar-alt', 'Planification', 'Calendrier, séances à venir et réalisées', 'user.calendar.index'],
                        ['fa-chart-column', 'Mes progrès', 'Kilomètres, régularité, ressenti, douleurs', 'user.progress'],
                        ['fa-book', 'Carnets', 'Vos contenus rangés par thème, export PDF', 'user.notebooks.index'],
                        ['fa-mobile-screen-button', 'Application', 'Sur l\'écran d\'accueil, avec notifications', 'application'],
                    ]],
                ] as [$icon, $title, $text, $items])
                    <div class="col-lg-4">
                        <div class="ft-pillar">
                            <div class="ft-pillar-head">
                                <span class="gd-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                                <div>
                                    <h3 class="h4 fw-bold mb-0">{{ $title }}</h3>
                                    <small class="text-muted">{{ $text }}</small>
                                </div>
                            </div>
                            <ul>
                                @foreach ($items as [$itemIcon, $itemTitle, $itemText, $route])
                                    <li>
                                        <i class="fas {{ $itemIcon }}" aria-hidden="true"></i>
                                        <span><a href="{{ route($route) }}">{{ $itemTitle }}</a><small>{{ $itemText }}</small></span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Comment ça marche --}}
    <section class="gd-section gd-section--alt">
        <div class="container-lg">
            <span class="gd-kicker">Simple</span>
            <h2 class="mb-4">Comment ça marche ?</h2>
            <div class="row g-4 pt-2">
                @foreach ([
                    ['Créez votre compte', 'En 2 minutes, en indiquant votre profil : nageur, triathlète, entraîneur, enseignant…'],
                    ['Choisissez votre formule', '3, 6 ou 12 mois, en paiement unique : tout le contenu et les outils de suivi sont débloqués.'],
                    ['Entraînez-vous et progressez', 'Planifiez, réalisez, complétez vos séances : vos statistiques se construisent toutes seules.'],
                ] as $i => [$title, $text])
                    <div class="col-md-4">
                        <div class="gd-step">
                            <span class="gd-step-num" aria-hidden="true">{{ $i + 1 }}</span>
                            <h3>{{ $title }}</h3>
                            <p class="mb-0">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Pour qui --}}
    <section class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Pour qui ?</span>
            <h2 class="mb-4">Un espace qui s'adapte à vous</h2>
            <div class="row g-4">
                @foreach ([
                    ['fa-person-swimming', 'Nageurs et triathlètes', 'Des séances adaptées à votre niveau, un calendrier, et des graphiques pour voir vos progrès semaine après semaine.'],
                    ['fa-chalkboard-user', 'Entraîneurs', 'Fiches techniques, éducatifs, séances réutilisables et carnets pour préparer vos groupes plus vite.'],
                    ['fa-school', 'Enseignants et clubs', 'Des supports pédagogiques et des documents prêts à imprimer. Inscriptions collectives sur demande.'],
                ] as [$icon, $title, $text])
                    <div class="col-md-4">
                        <div class="gd-card">
                            <span class="gd-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                            <h3>{{ $title }}</h3>
                            <p class="mb-0">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Outils gratuits : essayer tout de suite --}}
    <section id="outils" class="gd-section gd-section--alt">
        <div class="container-lg">
            <span class="gd-kicker">Gratuit, sans inscription</span>
            <h2 class="mb-2">Essayez dès maintenant</h2>
            <p class="text-muted mb-4">Nos outils et calculateurs sont accessibles à tous.</p>
            <div class="row g-3">
                @foreach ([
                    ['fa-stopwatch', 'Chronomètre natation', 'tools.chronometre'],
                    ['fa-chart-line', 'Prédicteur de temps natation', 'tools.swimming-predictor'],
                    ['fa-gauge-high', 'Calculateur de VNC', 'tools.vnc'],
                    ['fa-person-swimming', 'Planificateur natation', 'tools.swimming-planner'],
                    ['fa-medal', 'Planificateur triathlon', 'tools.triathlon-planner'],
                    ['fa-weight-scale', 'Calculateur d\'IMC', 'tools.bmi'],
                ] as [$icon, $title, $route])
                    @if (Route::has($route))
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route($route) }}" class="ft-tool">
                                <i class="fas {{ $icon }}" aria-hidden="true"></i>
                                <span class="fw-semibold flex-fill">{{ $title }}</span>
                                <i class="fas fa-arrow-right small" aria-hidden="true"></i>
                            </a>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="text-center mt-4">
                <a href="{{ route('tools.index') }}" class="btn btn-outline-primary">Voir tous les outils</a>
            </div>
        </div>
    </section>

    {{-- Témoignages --}}
    <section class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Ils utilisent Nataswim</span>
            <h2 class="mb-4">Ce qu'en disent nos utilisateurs</h2>
            <div class="row g-4">
                @foreach ([
                    ['Cette application a révolutionné mon approche de l\'entraînement. J\'ai amélioré mon 200m papillon de 3 secondes en seulement deux mois grâce aux séries personnalisées et au suivi précis.', 'Sophie E.', 'Nageuse de compétition'],
                    ['En tant qu\'entraîneur, je peux désormais gérer facilement les programmes de toute mon équipe. La possibilité de personnaliser les plans selon le niveau de chaque nageur est inestimable.', 'Nicolas G.', 'Coach de club'],
                    ['La planification intuitive et le suivi détaillé m\'ont permis d\'améliorer considérablement mes performances. L\'application s\'est parfaitement intégrée à ma préparation pour mon premier triathlon.', 'Thomas D.', 'Triathlète amateur'],
                ] as [$quote, $name, $role])
                    <div class="col-md-4">
                        <figure class="ft-quote mb-0">
                            <div class="text-warning mb-2" aria-label="5 étoiles sur 5">
                                @for ($i = 0; $i < 5; $i++)<i class="fas fa-star" aria-hidden="true"></i>@endfor
                            </div>
                            <blockquote class="mb-3">« {{ $quote }} »</blockquote>
                            <figcaption class="d-flex align-items-center gap-3">
                                <span class="ft-avatar" aria-hidden="true">{{ mb_substr($name, 0, 1) }}</span>
                                <span><strong class="d-block">{{ $name }}</strong><small class="text-muted">{{ $role }}</small></span>
                            </figcaption>
                        </figure>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Application --}}
    <section class="gd-section pt-0">
        <div class="container-lg">
            <div class="gd-app-band d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h2 class="h4 text-white mb-1"><i class="fas fa-mobile-screen-button me-2" aria-hidden="true"></i>Nataswim dans votre poche</h2>
                    <p class="mb-0 opacity-75">Installez l'application en 30 secondes : plein écran, barre de navigation et notifications.</p>
                </div>
                <a href="{{ route('application') }}" class="btn btn-light btn-lg">Installer l'application</a>
            </div>
        </div>
    </section>

    {{-- Formules + appel final --}}
    <section class="gd-section gd-section--alt">
        <div class="container-lg">
            <div class="ft-final">
                <h2 class="text-white mb-2">Prêt à transformer votre entraînement ?</h2>
                <p class="mb-4 opacity-75">Accès complet à tous les contenus et outils de suivi, en paiement unique, sans renouvellement automatique.</p>
                <div class="row g-3 justify-content-center mb-4">
                    @foreach ($plans as $key => $plan)
                        <div class="col-4 col-md-3 col-lg-2">
                            <div class="rounded-4 p-2 {{ $key === '12_months' ? 'bg-white text-dark' : 'border border-light border-opacity-50' }}">
                                <div class="small fw-semibold">{{ str_replace(' Premium', '', $plan['name']) }}</div>
                                <div class="h4 fw-bold mb-0 {{ $key === '12_months' ? 'text-gd' : '' }}">{{ number_format($plan['price'] / 100, 0, ',', ' ') }} €</div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @auth
                        <a href="{{ route('payments.index') }}" class="btn btn-light btn-lg"><i class="fas fa-crown me-2" aria-hidden="true"></i>Choisir ma formule</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-light btn-lg"><i class="fas fa-user-plus me-2" aria-hidden="true"></i>Créer mon compte</a>
                    @endauth
                    <a href="{{ route('guide') }}" class="btn btn-outline-light btn-lg">Comment utiliser l'application</a>
                </div>
                <p class="small mt-3 mb-0 opacity-75">Clubs, groupes, centres de formation : <a href="{{ route('contact') }}" class="text-white fw-semibold">contactez-nous</a>.</p>
            </div>
        </div>
    </section>
</div>
@endsection
