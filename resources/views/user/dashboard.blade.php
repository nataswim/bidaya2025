@extends('layouts.user')

@section('title', 'Mon tableau de bord')

@section('content')
{{-- Tableau de bord membre : données préparées par App\Http\Controllers\User\DashboardController --}}
<div class="mbr-dashboard">

    {{-- En haut : installer l'application, ou gérer les notifications si elle est installée --}}
    @include('user.partials.dashboard-app')

    {{-- Statut du compte --}}
    <section class="card border-0 shadow-sm mb-4 mbr-status" aria-labelledby="mbr-hello">
        <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 id="mbr-hello" class="h3 mb-1">Bonjour {{ $user->first_name ?: $user->name }} !</h1>
                <p class="mb-0 text-muted">
                    <span class="badge rounded-pill mbr-role me-2">{{ $status['label'] }}</span>
                    <span class="badge rounded-pill mbr-profile me-2">{{ $profileLabel }}</span>
                    Membre depuis {{ $user->created_at->translatedFormat('F Y') }}
                    @if ($status['isPremium'])
                        · @if ($status['premiumUntil']) Premium jusqu'au {{ $status['premiumUntil']->format('d/m/Y') }} @else Premium sans date de fin @endif
                    @endif
                </p>
            </div>
        </div>

        {{-- Messages selon la situation --}}
        @if ($status['pendingPayment'])
            <div class="mbr-status-note mbr-status-note--wait">
                <i class="fas fa-hourglass-half me-2" aria-hidden="true"></i>
                Votre paiement de <strong>{{ $status['pendingPayment']->formatted_price }}</strong>
                ({{ $status['pendingPayment']->plan_name }}) a bien été reçu : votre accès Premium sera activé très prochainement.
            </div>
        @elseif ($status['isVisitor'])
            <div class="mbr-status-note mbr-status-note--visitor">
                Votre profil visiteur est créé : vous pouvez déjà utiliser les outils du site et consulter les dossiers, fiches et articles thématiques.
                Passez au statut <strong>membre Premium</strong> pour planifier vos séances, suivre vos progrès, accéder aux plans d'entraînement
                et à tous les contenus : 3, 6 ou 12 mois, paiement unique, sans abonnement.
            </div>
            {{-- Comparatif Visiteur / Premium + bouton rouge « Passer Premium » --}}
            @include('user.partials.dashboard-compare')
        @elseif ($status['renewSoon'])
            <div class="mbr-status-note mbr-status-note--warn">
                <i class="fas fa-bell me-2" aria-hidden="true"></i>
                @if ($status['daysLeft'] > 0)
                    Votre accès Premium se termine dans <strong>{{ $status['daysLeft'] }} jour(s)</strong>.
                @else
                    Votre accès Premium se termine aujourd'hui.
                @endif
                <a href="{{ route('payments.index') }}" class="fw-semibold ms-1">Renouveler</a>
            </div>
        @endif
    </section>

    {{-- Ordre des blocs selon le profil : l'entraîneur voit d'abord les ressources --}}
    @if ($profile === \App\Support\MemberProfile::COACH)
        @include('user.partials.dashboard-tiles')
        @include('user.partials.dashboard-week')
    @else
        @include('user.partials.dashboard-week')
        @include('user.partials.dashboard-tiles')
    @endif

    {{-- Contenus du site : une carte blanche par rubrique --}}
    @include('user.partials.dashboard-site')

    {{-- Bien démarrer : disparaît quand toutes les étapes sont faites --}}
    @if ($onboarding)
        <section class="card border-0 shadow-sm mb-4 mbr-onboarding" aria-labelledby="mbr-start">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h2 id="mbr-start" class="h5 mb-0"><i class="fas fa-flag-checkered text-primary me-2" aria-hidden="true"></i>Bien démarrer</h2>
                    <small class="text-muted">{{ $onboarding['done'] }} / {{ $onboarding['total'] }} étapes</small>
                </div>
                <div class="progress mb-3" style="height: 6px;" role="progressbar" aria-label="Étapes réalisées"
                     aria-valuenow="{{ $onboarding['done'] }}" aria-valuemin="0" aria-valuemax="{{ $onboarding['total'] }}">
                    <div class="progress-bar" style="width: {{ round(100 * $onboarding['done'] / $onboarding['total']) }}%"></div>
                </div>
                <ul class="list-unstyled mb-0 mbr-steps">
                    @foreach ($onboarding['steps'] as $step)
                        <li class="{{ $step['done'] ? 'is-done' : '' }}">
                            <i class="fas {{ $step['done'] ? 'fa-check-circle' : 'fa-circle' }} me-2" aria-hidden="true"></i>
                            @if ($step['done'])
                                <span>{{ $step['label'] }}</span><span class="visually-hidden"> (fait)</span>
                            @else
                                <a href="{{ route($step['route']) }}">{{ $step['label'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Nouveautés : les 10 dernières publications, en bas de la page --}}
    @include('user.partials.dashboard-news')

    <div class="text-center my-4">
        {{-- Lien texte vers le guide --}}
        <a href="{{ route('guide') }}" class="btn btn-primary btn-lg fw-semibold px-4">Comment utiliser l'application</a>
    </div>
</div>
@endsection
