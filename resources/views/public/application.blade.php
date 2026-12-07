@extends('layouts.public')

@section('title', 'L\'application Nataswim')
@section('meta_description', 'Installez l\'application Nataswim sur Android, iPhone ou ordinateur en 30 secondes, activez les notifications et découvrez comment l\'utiliser.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/guide.css') . '?v=' . filemtime(public_path('css/guide.css')) }}">
@endpush

@section('content')
<div class="gd">

    {{-- En-tête (sans image) --}}
    <header class="gd-hero">
        <div class="container-lg">
            <span class="gd-chip mb-3"><i class="fas fa-mobile-screen-button" aria-hidden="true"></i>Gratuite · sans store · 30 secondes</span>
            <h1 class="mb-3">L'application Nataswim</h1>
            <p class="lead mb-4">Nataswim sur l'écran d'accueil de votre téléphone : ouverture en plein écran, barre de navigation en bas et notifications des nouveautés.</p>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                {{-- Bouton affiché quand le navigateur permet l'installation directe (Android, Chrome, Edge) --}}
                <button type="button" class="btn btn-light btn-lg" id="appInstallNow" hidden>
                    <i class="fas fa-download me-2" aria-hidden="true"></i>Installer maintenant
                </button>
                <span class="gd-chip" id="appInstalled" hidden><i class="fas fa-check" aria-hidden="true"></i>L'application est installée sur cet appareil</span>
                <a href="#installer" class="btn btn-outline-light btn-lg">Voir comment installer</a>
            </div>
        </div>
    </header>

    @include('public.partials.guide-tabs', ['toc' => [
        ['#pourquoi', 'Pourquoi l\'installer'],
        ['#installer', 'Installer'],
        ['#notifications', 'Notifications'],
        ['#utiliser', 'Utiliser l\'application'],
        ['#faq-app', 'Questions fréquentes'],
    ]])

    {{-- 1. Pourquoi --}}
    <section id="pourquoi" class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Les avantages</span>
            <h2 class="mb-4">Pourquoi installer l'application ?</h2>
            <div class="row g-4">
                @foreach ([
                    ['fa-bolt', 'Accès en un geste', 'Une icône Nataswim sur l\'écran d\'accueil, comme une application classique.'],
                    ['fa-expand', 'Plein écran', 'Sans barre d\'adresse : plus de place pour vos séances et vos fiches.'],
                    ['fa-bell', 'Notifications', 'Nouveaux articles, annonces et rappels directement sur votre téléphone.'],
                    ['fa-hand-pointer', 'Raccourcis', 'Appui long sur l\'icône : enregistrer une séance, Mes progrès, Mes carnets.'],
                ] as [$icon, $title, $text])
                    <div class="col-sm-6 col-lg-3">
                        <div class="gd-card">
                            <span class="gd-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                            <h3>{{ $title }}</h3>
                            <p class="mb-0">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="small text-muted mt-4 mb-0"><i class="fas fa-circle-info me-1" aria-hidden="true"></i>Aucun téléchargement depuis un store et presque aucun espace utilisé : l'application est le site Nataswim, toujours à jour.</p>
        </div>
    </section>

    {{-- 2. Installer --}}
    <section id="installer" class="gd-section gd-section--alt">
        <div class="container-lg">
            <span class="gd-kicker">Installation</span>
            <h2 class="mb-2">Installer en 30 secondes</h2>
            <p class="text-muted mb-4">Choisissez votre appareil (nous avons présélectionné le vôtre).</p>

            <ul class="nav nav-pills gd-device gap-2 mb-4" role="tablist">
                <li class="nav-item" role="presentation"><button class="nav-link active" id="tab-android" data-bs-toggle="pill" data-bs-target="#pane-android" type="button" role="tab" aria-controls="pane-android" aria-selected="true"><i class="fab fa-android me-2" aria-hidden="true"></i>Android</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" id="tab-ios" data-bs-toggle="pill" data-bs-target="#pane-ios" type="button" role="tab" aria-controls="pane-ios" aria-selected="false"><i class="fab fa-apple me-2" aria-hidden="true"></i>iPhone / iPad</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" id="tab-desktop" data-bs-toggle="pill" data-bs-target="#pane-desktop" type="button" role="tab" aria-controls="pane-desktop" aria-selected="false"><i class="fas fa-laptop me-2" aria-hidden="true"></i>Ordinateur</button></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="pane-android" role="tabpanel" aria-labelledby="tab-android" tabindex="0">
                    <ol class="gd-phone-steps">
                        <li>Ouvrez <strong>nataswim.fr</strong> avec <strong>Chrome</strong>.</li>
                        <li>Appuyez sur le menu <span class="gd-key"><i class="fas fa-ellipsis-vertical" aria-hidden="true"></i> trois points</span> en haut à droite.</li>
                        <li>Choisissez <span class="gd-key">Installer l'application</span> (ou <span class="gd-key">Ajouter à l'écran d'accueil</span>).</li>
                        <li>Confirmez avec <span class="gd-key">Installer</span> : l'icône Nataswim apparaît sur votre écran d'accueil.</li>
                    </ol>
                    <p class="small text-muted mb-0">Un bandeau « Installer » peut aussi apparaître de lui-même en bas de l'écran : il suffit d'appuyer dessus.</p>
                </div>
                <div class="tab-pane fade" id="pane-ios" role="tabpanel" aria-labelledby="tab-ios" tabindex="0">
                    <ol class="gd-phone-steps">
                        <li>Ouvrez <strong>nataswim.fr</strong> avec <strong>Safari</strong> (obligatoire sur iPhone).</li>
                        <li>Appuyez sur le bouton <span class="gd-key"><i class="fas fa-arrow-up-from-bracket" aria-hidden="true"></i> Partager</span> en bas de l'écran.</li>
                        <li>Faites défiler et choisissez <span class="gd-key"><i class="far fa-square-plus" aria-hidden="true"></i> Sur l'écran d'accueil</span>.</li>
                        <li>Appuyez sur <span class="gd-key">Ajouter</span> en haut à droite : c'est installé.</li>
                    </ol>
                    <p class="small text-muted mb-0">Les notifications sur iPhone et iPad nécessitent iOS 16.4 ou plus récent, et l'application installée de cette façon.</p>
                </div>
                <div class="tab-pane fade" id="pane-desktop" role="tabpanel" aria-labelledby="tab-desktop" tabindex="0">
                    <ol class="gd-phone-steps">
                        <li>Ouvrez <strong>nataswim.fr</strong> avec <strong>Chrome</strong> ou <strong>Edge</strong>.</li>
                        <li>Cliquez sur l'icône <span class="gd-key"><i class="fas fa-desktop" aria-hidden="true"></i> Installer</span> à droite de la barre d'adresse.</li>
                        <li>Confirmez avec <span class="gd-key">Installer</span> : Nataswim s'ouvre dans sa propre fenêtre et dans vos applications.</li>
                    </ol>
                    <p class="small text-muted mb-0">Membre connecté : le bouton « Installer l'application » est aussi en bas du menu de votre espace.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Notifications --}}
    <section id="notifications" class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Restez informé</span>
            <h2 class="mb-4">Activer les notifications</h2>
            <div class="row g-4">
                <div class="col-lg-7">
                    <ol class="gd-phone-steps">
                        <li>Ouvrez l'application installée.</li>
                        <li>Dans le bandeau « Recevoir les nouveautés et rappels Nataswim ? », appuyez sur <span class="gd-key">Activer</span>.</li>
                        <li>Acceptez la demande d'autorisation du téléphone.</li>
                        <li>Connectez-vous à votre compte pour recevoir aussi les messages qui vous sont personnellement adressés.</li>
                    </ol>
                </div>
                <div class="col-lg-5">
                    <div class="gd-card">
                        <span class="gd-icon" aria-hidden="true"><i class="fas fa-bell"></i></span>
                        <h3>Ce que vous recevrez</h3>
                        <ul class="gd-how">
                            <li>Les nouveaux articles</li>
                            <li>Les annonces de Nataswim (stages, nouveautés…)</li>
                            <li>Le rappel avant la fin de votre Premium</li>
                        </ul>
                        <p class="mb-0">Vous avez dit « Plus tard » ? Activez-les à tout moment dans <a href="{{ route('user.messages') }}">Messages</a> de votre espace, où vous pouvez aussi les désactiver.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Utiliser --}}
    <section id="utiliser" class="gd-section gd-section--alt">
        <div class="container-lg">
            <span class="gd-kicker">Au quotidien</span>
            <h2 class="mb-4">Utiliser l'application</h2>
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="gd-card">
                        <h3><i class="fas fa-compass text-gd me-2" aria-hidden="true"></i>Sur le site : la barre du bas</h3>
                        <p>Elle vous suit sur toutes les pages pour aller à l'essentiel :</p>
                        <div class="gd-mock-bar mb-2" aria-hidden="true">
                            <span class="is-on"><i class="fas fa-house"></i>Accueil</span>
                            <span><i class="fas fa-newspaper"></i>Articles</span>
                            <span><i class="fas fa-person-swimming"></i>Séances</span>
                            <span><i class="fas fa-calculator"></i>Outils</span>
                            <span><i class="fas fa-circle-user"></i>Mon espace</span>
                        </div>
                        <p class="small text-muted mb-0">« Mon espace » devient « Connexion » si vous n'êtes pas connecté. Le menu complet reste en haut (bouton ☰).</p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="gd-card">
                        <h3><i class="fas fa-circle-user text-gd me-2" aria-hidden="true"></i>Dans votre espace membre</h3>
                        <p>Une barre dédiée à votre entraînement :</p>
                        <div class="gd-mock-bar mb-2" aria-hidden="true">
                            <span class="is-on"><i class="fas fa-house"></i>Accueil</span>
                            <span><i class="fas fa-calendar-plus"></i>Planifier</span>
                            <span><i class="fas fa-chart-line"></i>Progrès</span>
                            <span><i class="fas fa-circle-user"></i>Compte</span>
                        </div>
                        <p class="small text-muted mb-0">Le menu complet (carnets, plans, messages…) s'ouvre avec le bouton ☰ en haut à gauche ; la cloche affiche vos messages non lus.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="gd-card">
                        <h3><i class="fas fa-hand-pointer text-gd me-2" aria-hidden="true"></i>Raccourcis</h3>
                        <p class="mb-0">Appui long sur l'icône Nataswim (Android, ordinateur) : <strong>Enregistrer une séance</strong>, <strong>Mes progrès</strong>, <strong>Mes carnets</strong>.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="gd-card">
                        <h3><i class="fas fa-stopwatch text-gd me-2" aria-hidden="true"></i>Au bord du bassin</h3>
                        <p class="mb-0">Ouvrez la séance du jour, puis « Enregistrer une séance » à la fin : durée, distance et ressenti en 30 secondes.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="gd-card">
                        <h3><i class="fas fa-wifi text-gd me-2" aria-hidden="true"></i>Sans connexion</h3>
                        <p class="mb-0">Nataswim a besoin d'internet. Sans réseau, une page vous le signale avec un bouton « Réessayer ».</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. FAQ --}}
    <section id="faq-app" class="gd-section">
        <div class="container-lg">
            <span class="gd-kicker">Besoin d'aide ?</span>
            <h2 class="mb-4">Questions fréquentes</h2>
            <div class="accordion gd-faq" id="appFaq">
                @foreach ([
                    ['L\'application est-elle payante ?', 'Non. L\'installation est gratuite ; les contenus réservés restent accessibles avec un compte Premium, comme sur le site.'],
                    ['Je ne vois pas « Installer l\'application » sur Android', 'Vérifiez que vous utilisez Chrome (pas un navigateur intégré à une autre application comme Facebook ou Instagram). Sinon, choisissez « Ajouter à l\'écran d\'accueil ».'],
                    ['Sur iPhone, je ne trouve pas « Sur l\'écran d\'accueil »', 'Ouvrez le site dans Safari (et non Chrome ou une autre application), puis faites défiler la liste du bouton Partager vers le bas.'],
                    ['Faut-il mettre à jour l\'application ?', 'Non : elle se met à jour toute seule, c\'est toujours la dernière version du site.'],
                    ['Je ne reçois pas les notifications', 'Vérifiez que l\'application est installée, que les notifications sont autorisées pour Nataswim dans les réglages du téléphone, et sur iPhone qu\'iOS est en version 16.4 ou plus.'],
                    ['Comment désinstaller l\'application ?', 'Comme toute application : appui long sur l\'icône, puis « Supprimer » ou « Désinstaller ». Votre compte et vos données ne sont pas touchés.'],
                ] as $i => [$question, $answer])
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="afaq-h{{ $i }}">
                            <button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#afaq-{{ $i }}"
                                    aria-expanded="{{ $i ? 'false' : 'true' }}" aria-controls="afaq-{{ $i }}">{{ $question }}</button>
                        </h3>
                        <div id="afaq-{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" aria-labelledby="afaq-h{{ $i }}" data-bs-parent="#appFaq">
                            <div class="accordion-body">{{ $answer }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="text-center mt-4">
                <a href="{{ route('guide') }}" class="btn btn-outline-primary"><i class="fas fa-book-open me-2" aria-hidden="true"></i>Retour au guide d'utilisation</a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
// Présélection de l'appareil et bouton « Installer maintenant »
document.addEventListener('DOMContentLoaded', function () {
    const ua = navigator.userAgent || '';
    const isIos = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isAndroid = /Android/i.test(ua);
    const tab = document.getElementById(isIos ? 'tab-ios' : (isAndroid ? 'tab-android' : 'tab-desktop'));
    if (tab && window.bootstrap) bootstrap.Tab.getOrCreateInstance(tab).show();

    const installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const btn = document.getElementById('appInstallNow');
    if (installed) {
        document.getElementById('appInstalled').hidden = false;
        return;
    }
    const show = () => { if (window.nataswimInstallPrompt) btn.hidden = false; };
    document.addEventListener('nataswim:installable', show);
    show();
    btn.addEventListener('click', async () => {
        const prompt = window.nataswimInstallPrompt;
        if (!prompt) return;
        prompt.prompt();
        const choice = await prompt.userChoice;
        window.nataswimInstallPrompt = null;
        btn.hidden = true;
        if (choice && choice.outcome === 'accepted') document.getElementById('appInstalled').hidden = false;
    });
});
</script>
@endpush
