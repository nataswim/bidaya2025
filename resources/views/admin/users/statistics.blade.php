@extends('layouts.admin')

@section('title', 'Statistiques des utilisateurs')
@section('page-title', 'Statistiques des utilisateurs')
@section('page-description', 'Inscriptions, âges, pays, derniers inscrits et dernières connexions')

@section('content')
@php
    $maxAge = max(1, collect($ages)->max('count'));
    $maxCountry = max(1, collect($countries)->max('count'));
@endphp

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-users me-2" aria-hidden="true"></i>Liste des utilisateurs</a>
</div>

{{-- Inscriptions --}}
<div class="row g-3 mb-4">
    @foreach ([['week', 'Cette semaine', 'fa-calendar-week'], ['month', 'Ce mois-ci', 'fa-calendar-alt'], ['year', 'Cette année', 'fa-calendar'], ['total', 'Total des membres', 'fa-users']] as [$key, $label, $icon])
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted"><i class="fas {{ $icon }} me-1" aria-hidden="true"></i>{{ $key === 'total' ? $label : 'Inscrits ' . mb_strtolower($label) }}</small>
                    <div class="h2 mb-0 text-primary">{{ $registrations[$key] }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    {{-- Tranches d'âge --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white p-3"><h2 class="h5 mb-0"><i class="fas fa-birthday-cake text-primary me-2" aria-hidden="true"></i>Par tranche d'âge</h2></div>
            <div class="card-body">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @foreach ($ages as $group)
                            <tr>
                                <th scope="row" class="fw-normal text-nowrap" style="width: 40%">{{ $group['label'] }}</th>
                                <td><div class="progress" style="height: 10px;" aria-hidden="true"><div class="progress-bar" style="width: {{ round(100 * $group['count'] / $maxAge) }}%"></div></div></td>
                                <td class="text-end fw-semibold" style="width: 60px">{{ $group['count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Pays --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white p-3"><h2 class="h5 mb-0"><i class="fas fa-globe-europe text-primary me-2" aria-hidden="true"></i>Par pays</h2></div>
            <div class="card-body" style="max-height: 420px; overflow-y: auto;">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @foreach ($countries as $country)
                            <tr>
                                <th scope="row" class="fw-normal" style="width: 40%">{{ $country['name'] }}</th>
                                <td><div class="progress" style="height: 10px;" aria-hidden="true"><div class="progress-bar bg-info" style="width: {{ round(100 * $country['count'] / $maxCountry) }}%"></div></div></td>
                                <td class="text-end fw-semibold" style="width: 60px">{{ $country['count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    @foreach ([['Les 5 derniers inscrits', 'fa-user-plus', $latestRegistered, 'created_at', 'Inscrit'], ['Les 5 dernières connexions', 'fa-clock', $latestLogins, 'last_login_at', 'Connecté']] as [$title, $icon, $list, $dateField, $verb])
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white p-3"><h2 class="h5 mb-0"><i class="fas {{ $icon }} text-primary me-2" aria-hidden="true"></i>{{ $title }}</h2></div>
                @if ($list->isEmpty())
                    <p class="text-muted p-3 mb-0">Aucune donnée pour le moment.</p>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($list as $member)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span>
                                    <a href="{{ route('admin.users.show', $member) }}" class="fw-semibold text-decoration-none">{{ $member->full_name }}</a>
                                    <small class="text-muted d-block">{{ $member->email }}@if ($member->location) · {{ $member->location }}@endif</small>
                                </span>
                                <small class="text-muted text-nowrap" title="{{ $member->$dateField->format('d/m/Y H:i') }}">{{ $verb }} {{ $member->$dateField->diffForHumans() }}</small>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
