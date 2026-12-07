@extends('layouts.admin')

@section('title', 'Premiums qui expirent')
@section('page-title', 'Premiums qui expirent')
@section('page-description', 'Accès Premium qui se terminent dans les 30 jours ou terminés depuis moins de 30 jours')

@section('content')
{{-- Un rappel automatique part 15 jours puis 3 jours avant la fin (commande premium:remind) --}}
<div class="alert alert-info mb-4">
    <i class="fas fa-info-circle me-2" aria-hidden="true"></i>
    Un e-mail de rappel est envoyé automatiquement 15 jours puis 3 jours avant la fin. Le bouton « Rappel » permet de le renvoyer à la main.
</div>

@foreach ([
    ['title' => 'Se terminent dans les 30 jours', 'users' => $expiring, 'icon' => 'fa-hourglass-half', 'empty' => 'Aucun accès Premium ne se termine dans les 30 prochains jours.', 'remind' => true],
    ['title' => 'Terminés depuis moins de 30 jours', 'users' => $expired, 'icon' => 'fa-user-clock', 'empty' => 'Aucun accès Premium terminé récemment.', 'remind' => false],
] as $bloc)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0"><i class="fas {{ $bloc['icon'] }} text-primary me-2" aria-hidden="true"></i>{{ $bloc['title'] }}</h2>
            <span class="badge bg-primary rounded-pill">{{ $bloc['users']->count() }}</span>
        </div>
        <div class="card-body p-0">
            @if ($bloc['users']->isEmpty())
                <p class="text-muted p-3 mb-0">{{ $bloc['empty'] }}</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3">Membre</th>
                                <th>Profil</th>
                                <th>Fin du Premium</th>
                                <th>Dernière connexion</th>
                                <th class="text-end px-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bloc['users'] as $member)
                                @php $days = (int) ceil(now()->diffInDays($member->premium_until, false)); @endphp
                                <tr>
                                    <td class="px-3">
                                        <a href="{{ route('admin.users.show', $member) }}" class="fw-semibold text-decoration-none">{{ $member->name }}</a>
                                        <br><small class="text-muted">{{ $member->email }}</small>
                                    </td>
                                    <td><small>{{ $member->bio ? str_replace(' | ', ', ', $member->bio) : '–' }}</small></td>
                                    <td>
                                        {{ $member->premium_until->format('d/m/Y') }}
                                        <br><small class="{{ $days <= 3 ? 'text-danger' : 'text-muted' }}">
                                            {{ $days > 0 ? "dans {$days} jour(s)" : ($days === 0 ? "aujourd'hui" : 'il y a ' . abs($days) . ' jour(s)') }}
                                        </small>
                                    </td>
                                    <td><small class="text-muted">{{ $member->last_login_at ? $member->last_login_at->diffForHumans() : 'Jamais connecté' }}</small></td>
                                    <td class="text-end px-3">
                                        <a href="mailto:{{ $member->email }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="fas fa-envelope me-1" aria-hidden="true"></i>Écrire
                                        </a>
                                        @if ($bloc['remind'])
                                            <form method="POST" action="{{ route('admin.premiums.remind', $member) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-bell me-1" aria-hidden="true"></i>Rappel
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endforeach
@endsection
