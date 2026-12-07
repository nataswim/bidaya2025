@extends('layouts.public')

@section('title', 'Guide d\'utilisation')
@section('meta_description', 'Guide d\'utilisation de Nataswim : par où commencer, ressources, espace membre, planification, progrès, carnets, notifications, formules Premium et questions fréquentes.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/guide.css') . '?v=' . filemtime(public_path('css/guide.css')) }}">
@endpush

@section('content')
@php
    // Formules Premium (config/stripe.php)
    $plans = config('stripe.plans');
@endphp
<div class="gd">

    {{-- En-tête (sans image) --}}
    <header class="gd-hero">
        <div class="container-lg">
            <span class="gd-chip mb-3"><i class="fas fa-book-open" aria-hidden="true"></i>Aide Nataswim</span>
            <h1 class="mb-3">Guide d'utilisation</h1>
            <p class="lead mb-4">Découvrez tout ce que ce site peut vous offrir, et comment en tirer le meilleur en quelques minutes.</p>
            <div class="d-flex flex-wrap gap-2">
                @auth
                    <a href="{{ route('user.dashboard') }}" class="btn btn-light btn-lg"><i class="fas fa-circle-user me-2" aria-hidden="true"></i>Ouvrir mon espace</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-light btn-lg"><i class="fas fa-user-plus me-2" aria-hidden="true"></i>Créer mon compte</a>
                @endauth
                <a href="{{ route('application') }}" class="btn btn-outline-light btn-lg"><i class="fas fa-mobile-screen-button me-2" aria-hidden="true"></i>Installer l'application</a>
            </div>
        </div>
    </header>

    @include('public.partials.guide-tabs', ['toc' => [
        ['#demarrer', 'Par où commencer'],
        ['#profil', 'Selon votre profil'],
        ['#ressources', 'Les ressources'],
        ['#espace', 'Votre espace'],
        ['#seance', 'Une séance type'],
        ['#premium', 'Visiteur ou Premium'],
        ['#faq', 'Questions fréquentes'],
    ]])

    {{-- 1. Par où commencer --}}
    <section id="demarrer" class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Prise en main</span>
            <h2 class="mb-4">Par où commencer ?</h2>
            <div class="row g-4 pt-2">
                <div class="col-md-4">
                    <div class="gd-step">
                        <span class="gd-step-num" aria-hidden="true">1</span>
                        <h3>Créez votre compte</h3>
                        <p class="mb-2">Quelques informations (dont votre profil : nageur, triathlète, entraîneur…) et votre formule.</p>
                        <a href="{{ route('register') }}" class="fw-semibold">S'inscrire</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="gd-step">
                        <span class="gd-step-num" aria-hidden="true">2</span>
                        <h3>Activez le Premium</h3>
                        <p class="mb-2">Réglez votre formule (3, 6 ou 12 mois, paiement unique) : l'accès Premium s'active automatiquement.</p>
                        <a href="{{ route('payments.index') }}" class="fw-semibold">Voir les formules</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="gd-step">
                        <span class="gd-step-num" aria-hidden="true">3</span>
                        <h3>Suivez « Bien démarrer »</h3>
                        <p class="mb-2">Votre tableau de bord vous guide pas à pas : profil, premier carnet, première séance, premier plan.</p>
                        <a href="{{ route('user.dashboard') }}" class="fw-semibold">Mon tableau de bord</a>
                    </div>
                </div>
            </div>
            <p class="small text-muted mt-4 mb-0">
                <i class="fas fa-lightbulb text-warning me-1" aria-hidden="true"></i>
                Astuce : installez l'application sur votre téléphone pour retrouver Nataswim en un geste et recevoir les nouveautés.
                <a href="{{ route('application') }}">Voir comment faire</a>.
            </p>
        </div>
    </section>

    {{-- 2. Selon le profil --}}
    <section id="profil" class="gd-section gd-section--alt">
        <div class="container-lg">
            <span class="gd-kicker">Votre parcours</span>
            <h2 class="mb-2">Selon votre profil</h2>
            <p class="text-muted mb-4">Votre espace s'adapte au profil choisi à l'inscription (modifiable dans « Mon profil »).</p>
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="gd-path gd-path--sport">
                        <h3 class="h5 fw-bold"><i class="fas fa-person-swimming me-2" aria-hidden="true"></i>Nageur, triathlète, sportif</h3>
                        <ol>
                            <li>Choisissez un <a href="{{ route('user.training.index') }}">plan d'entraînement</a> ou des <a href="{{ route('public.workouts.index') }}">séances</a>.</li>
                            <li>Planifiez vos séances dans votre <a href="{{ route('user.calendar.index') }}">calendrier</a>.</li>
                            <li>Après l'entraînement, complétez la séance : durée, distance, ressenti.</li>
                            <li>Suivez vos kilomètres et votre régularité dans <a href="{{ route('user.progress') }}">Mes progrès</a>.</li>
                        </ol>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="gd-path gd-path--coach">
                        <h3 class="h5 fw-bold"><i class="fas fa-chalkboard-user me-2" aria-hidden="true"></i>Entraîneur, enseignant</h3>
                        <ol>
                            <li>Puisez dans les <a href="{{ route('public.fiches.index') }}">fiches techniques</a> et les <a href="{{ route('public.videos.index') }}">vidéos</a>.</li>
                            <li>Réutilisez les <a href="{{ route('public.workouts.index') }}">séances prêtes</a> et les <a href="{{ route('exercices.index') }}">exercices</a>.</li>
                            <li>Rangez vos contenus favoris dans des <a href="{{ route('user.notebooks.index') }}">carnets</a> (par groupe, par thème…).</li>
                            <li>Téléchargez les <a href="{{ route('ebook.index') }}">documents et eBooks</a>, et utilisez les <a href="{{ route('tools.index') }}">calculateurs</a>.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Ressources --}}
    <section id="ressources" class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Bibliothèque</span>
            <h2 class="mb-2">Les ressources du site</h2>
            <p class="text-muted mb-4">Tout est accessible depuis le menu du site (ou la barre du bas sur téléphone).</p>
            <div class="row g-4">
                @foreach ([
                    ['fa-newspaper', 'Articles', 'Dossiers sur la natation, le triathlon, la préparation physique et la santé.', 'public.index', 'mixed'],
                    ['fa-file-alt', 'Fiches techniques', (($totalFiches ?? 0) ? $totalFiches . ' fiches : ' : 'Fiches : ') . 'technique de nage, pédagogie, éducatifs, avec schémas.', 'public.fiches.index', 'mixed'],
                    ['fa-video', 'Vidéos', 'Démonstrations et analyses de mouvements, classées par thème.', 'public.videos.index', 'mixed'],
                    ['fa-person-swimming', 'Séances', 'Séances détaillées, prêtes à nager ou à adapter, par niveau et objectif.', 'public.workouts.index', 'mixed'],
                    ['fa-dumbbell', 'Exercices', (($totalExercices ?? 0) ? $totalExercices . ' exercices' : 'Exercices') . ' de musculation et de préparation physique, avec consignes.', 'exercices.index', 'mixed'],
                    ['fa-download', 'Documents & eBooks', (($totalDownloads ?? 0) ? $totalDownloads . ' ressources' : 'Ressources') . ' à télécharger (guides, plans, supports).', 'ebook.index', 'premium'],
                    ['fa-calculator', 'Outils & calculateurs', 'Allures, VMA, chronomètre, nutrition, IMC, planificateurs… gratuits.', 'tools.index', 'free'],
                    ['fa-graduation-cap', 'Catalogue de formation', 'Des parcours organisés en sections, modules et unités.', 'public.catalogue.index', 'mixed'],
                ] as [$icon, $title, $text, $route, $access])
                    <div class="col-sm-6 col-lg-3">
                        <a href="{{ route($route) }}" class="gd-card">
                            <span class="gd-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                            <h3>{{ $title }}
                                @if ($access === 'free')<span class="gd-badge gd-badge--free">Gratuit</span>
                                @elseif ($access === 'premium')<span class="gd-badge gd-badge--premium">Premium</span>
                                @else<span class="gd-badge gd-badge--free">Aperçu gratuit</span>@endif
                            </h3>
                            <p>{{ $text }}</p>
                            <span class="gd-more">Explorer <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Espace membre --}}
    <section id="espace" class="gd-section gd-section--alt">
        <div class="container-lg">
            <span class="gd-kicker">Espace membre</span>
            <h2 class="mb-2">Votre espace, fonction par fonction</h2>
            <p class="text-muted mb-4">Accessible avec « Mon espace » (ou « Connexion ») en haut du site et dans la barre du bas sur téléphone.</p>
            <div class="row g-4">
                @foreach ([
                    ['fa-house', 'Tableau de bord', 'Votre statut, votre semaine et vos accès rapides en un coup d\'œil.',
                        ['« Bien démarrer » vous guide étape par étape', 'Rappel quand votre Premium arrive à échéance'], 'user.dashboard', null, false],
                    ['fa-calendar-alt', 'Planification', 'Votre calendrier d\'entraînement et d\'événements.',
                        ['Planifiez une séance à venir', 'Ou enregistrez directement une séance déjà faite', 'Complétez : durée, distance, ressenti, objectif'], 'user.calendar.index', 'guideplanif', true],
                    ['fa-chart-line', 'Mes progrès', 'Vos statistiques calculées à partir des séances complétées.',
                        ['Kilomètres et heures par semaine et par mois', 'Régularité, ressenti, objectifs', 'Douleurs signalées pour éviter la surcharge'], 'user.progress', null, true],
                    ['fa-route', 'Plans d\'entraînement', 'Des programmes structurés en cycles et séances.',
                        ['Choisissez un plan et cliquez « Commencer »', 'Suivez votre avancement séance après séance'], 'user.training.index', null, true],
                    ['fa-book', 'Carnets', 'Vos dossiers personnels pour ranger articles, fiches, vidéos, séances…',
                        ['Créez un carnet par thème ou par groupe', 'Ajoutez un contenu depuis sa page', 'Exportez votre carnet en PDF'], 'user.notebooks.index', 'guidecarnet', true],
                    ['fa-bell', 'Messages et notifications', 'Les annonces, nouveaux articles et rappels de Nataswim.',
                        ['La cloche indique les messages non lus', 'Activez les notifications sur votre téléphone'], 'user.messages', null, false],
                ] as [$icon, $title, $text, $how, $route, $guide, $premium])
                    <div class="col-md-6 col-lg-4">
                        <div class="gd-card">
                            <span class="gd-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                            <h3>{{ $title }} @if ($premium)<span class="gd-badge gd-badge--premium">Premium</span>@endif</h3>
                            <p>{{ $text }}</p>
                            <ul class="gd-how">
                                @foreach ($how as $line)<li>{{ $line }}</li>@endforeach
                            </ul>
                            <div class="mt-auto d-flex flex-wrap gap-3">
                                <a href="{{ route($route) }}" class="gd-more text-decoration-none">Ouvrir <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                                @if ($guide)
                                    <a href="{{ route($guide) }}" class="small text-muted">Guide détaillé</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Une séance type --}}
    <section id="seance" class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">En pratique</span>
            <h2 class="mb-2">Une séance type en 4 étapes</h2>
            <p class="text-muted mb-4">La boucle qui vous fait progresser, semaine après semaine.</p>
            <div class="gd-loop">
                <div class="gd-loop-item"><i class="fas fa-calendar-plus" aria-hidden="true"></i><h3 class="h6 fw-bold">1. Planifier</h3><p class="small text-muted mb-0">Choisissez la date, le type et, si vous le souhaitez, une séance du site.</p></div>
                <div class="gd-loop-item"><i class="fas fa-person-swimming" aria-hidden="true"></i><h3 class="h6 fw-bold">2. S'entraîner</h3><p class="small text-muted mb-0">Retrouvez le détail de la séance sur votre téléphone, au bord du bassin.</p></div>
                <div class="gd-loop-item"><i class="fas fa-pen-to-square" aria-hidden="true"></i><h3 class="h6 fw-bold">3. Compléter</h3><p class="small text-muted mb-0">Durée, distance, ressenti, objectif atteint : 30 secondes suffisent.</p></div>
                <div class="gd-loop-item"><i class="fas fa-chart-line" aria-hidden="true"></i><h3 class="h6 fw-bold">4. Progresser</h3><p class="small text-muted mb-0">Vos graphiques se mettent à jour : volume, régularité, ressenti.</p></div>
            </div>
            <div class="text-center mt-4">
                <a href="{{ route('user.calendar.create', ['mode' => 'done']) }}" class="btn btn-primary btn-lg"><i class="fas fa-plus me-2" aria-hidden="true"></i>Enregistrer ma première séance</a>
            </div>
        </div>
    </section>

    {{-- 6. Visiteur ou Premium --}}
    <section id="premium" class="gd-section gd-section--alt">
        <div class="container-lg">
            <span class="gd-kicker">Formules</span>
            <h2 class="mb-4">Visiteur ou Premium : quelle différence ?</h2>
            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <div class="table-responsive bg-white rounded-4 border">
                        <table class="table gd-compare mb-0">
                            <thead>
                                <tr><th scope="col">Fonction</th><th scope="col" class="text-center">Visiteur (gratuit)</th><th scope="col" class="text-center">Premium</th></tr>
                            </thead>
                            <tbody>
                                @foreach ([
                                    ['Outils et calculateurs', true, true],
                                    ['Aperçu des articles, fiches, vidéos et séances', true, true],
                                    ['Messages et notifications', true, true],
                                    ['Tous les contenus réservés aux membres', false, true],
                                    ['Documents et eBooks à télécharger', false, true],
                                    ['Planification et calendrier', false, true],
                                    ['Mes progrès (statistiques)', false, true],
                                    ['Plans d\'entraînement', false, true],
                                    ['Carnets personnels et export PDF', false, true],
                                ] as [$label, $visitor, $premium])
                                    <tr>
                                        <th scope="row" class="fw-normal">{{ $label }}</th>
                                        @foreach ([$visitor, $premium] as $ok)
                                            <td class="text-center">
                                                <i class="fas {{ $ok ? 'fa-check' : 'fa-xmark' }}" aria-hidden="true"></i>
                                                <span class="visually-hidden">{{ $ok ? 'Inclus' : 'Non inclus' }}</span>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="row g-3">
                        @foreach ($plans as $key => $plan)
                            <div class="col-4 col-lg-12">
                                <div class="gd-price {{ $key === '12_months' ? 'gd-price--best' : '' }}">
                                    <div class="fw-semibold">{{ $plan['name'] }}</div>
                                    <strong>{{ number_format($plan['price'] / 100, 0, ',', ' ') }} €</strong>
                                    <small class="text-muted">paiement unique</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('payments.index') }}" class="btn btn-primary w-100 mt-3"><i class="fas fa-crown me-2" aria-hidden="true"></i>Choisir ma formule</a>
                    <p class="small text-muted mt-3 mb-0">
                        Clubs, groupes, centres de formation : <a href="{{ route('contact') }}">contactez-nous</a> pour une inscription collective.
                        Vous avez participé à un stage, un camp ou une formation ? Utilisez le lien d'accès reçu à votre inscription.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Bandeau application --}}
    <section class="gd-section pb-0">
        <div class="container-lg">
            <div class="gd-app-band d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h2 class="h4 text-white mb-1"><i class="fas fa-mobile-screen-button me-2" aria-hidden="true"></i>Nataswim dans votre poche</h2>
                    <p class="mb-0 opacity-75">Installez l'application en 30 secondes : icône sur l'écran d'accueil, plein écran, notifications.</p>
                </div>
                <a href="{{ route('application') }}" class="btn btn-light btn-lg">Installer l'application</a>
            </div>
        </div>
    </section>

    {{-- 7. FAQ --}}
    <section id="faq" class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Besoin d'aide ?</span>
            <h2 class="mb-4">Questions fréquentes</h2>
            <div class="accordion gd-faq" id="guideFaq">
                @foreach ([
                    ['J\'ai oublié mon mot de passe', 'Sur la page de connexion, cliquez sur « Mot de passe oublié ? », saisissez votre adresse e-mail et suivez le lien reçu.'],
                    ['Comment renouveler mon Premium ?', 'Vous recevez un rappel 15 jours puis 3 jours avant la fin. Choisissez simplement une nouvelle formule dans « Abonnement » : vos carnets, votre calendrier et vos statistiques sont conservés.'],
                    ['Le Premium est-il un abonnement qui se renouvelle tout seul ?', 'Non : chaque formule (3, 6 ou 12 mois) est un paiement unique, sans renouvellement automatique.'],
                    ['Comment recevoir les notifications ?', 'Installez l\'application, puis appuyez sur « Activer » dans le bandeau proposé, ou dans « Messages » de votre espace. Les messages restent aussi visibles dans la cloche.'],
                    ['Comment modifier mon profil, mon pays ou ma ville ?', 'Dans votre espace, ouvrez « Mon profil » : toutes vos informations sont modifiables.'],
                    ['Comment supprimer mon compte ?', 'Dans « Mon profil », rubrique « Supprimer mon compte ». Vos données personnelles, carnets et calendrier sont effacés ; les paiements sont conservés de façon anonyme pour la comptabilité.'],
                ] as $i => [$question, $answer])
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="faq-h{{ $i }}">
                            <button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $i }}"
                                    aria-expanded="{{ $i ? 'false' : 'true' }}" aria-controls="faq-{{ $i }}">{{ $question }}</button>
                        </h3>
                        <div id="faq-{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" aria-labelledby="faq-h{{ $i }}" data-bs-parent="#guideFaq">
                            <div class="accordion-body">{{ $answer }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="text-center mt-4 mb-0">Une autre question ? <a href="{{ route('contact') }}" class="fw-semibold">Écrivez-nous</a>.</p>
        </div>
    </section>
</div>
@endsection
