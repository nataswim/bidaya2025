@extends('layouts.user')

@section('title', 'Mes progrès')

@section('content')
{{-- Mes progrès : données préparées par App\Services\TrainingProgressService --}}
@php
    $t = $stats['totals'];
    $maxKm = max(1, collect($stats['weeks'])->max('km'));
    $maxSessions = max(1, collect($stats['weeks'])->max('sessions'));
    $maxMonthKm = max(1, collect($stats['months'])->max('km'));
    $objTotal = array_sum($stats['objectives']);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Mes progrès</h1>
        <p class="text-muted mb-0">Calculés à partir des séances complétées dans votre calendrier ({{ \App\Services\TrainingProgressService::WEEKS }} dernières semaines).</p>
    </div>
    <a href="{{ route('user.calendar.create', ['mode' => 'done']) }}" class="btn btn-primary"><i class="fas fa-plus me-2" aria-hidden="true"></i>Enregistrer une séance</a>
</div>

@if (! $stats['hasData'])
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center">
            <span class="mbr-tile-icon mb-3" aria-hidden="true"><i class="fas fa-chart-line"></i></span>
            <h2 class="h5">Vos progrès apparaîtront ici</h2>
            <p class="text-muted mb-3">Planifiez une séance puis, une fois réalisée, complétez-la avec la durée, la distance et votre ressenti.</p>
            <a href="{{ route('user.calendar.index') }}" class="btn btn-outline-primary">Ouvrir mon calendrier</a>
        </div>
    </div>
@else
    {{-- Chiffres clés --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg"><div class="mbr-kpi bg-white shadow-sm"><strong>{{ $t['sessions'] }}</strong><span>séances réalisées</span></div></div>
        <div class="col-6 col-lg"><div class="mbr-kpi bg-white shadow-sm"><strong>{{ number_format($t['km'], 1, ',', ' ') }}</strong><span>kilomètres</span></div></div>
        <div class="col-6 col-lg"><div class="mbr-kpi bg-white shadow-sm"><strong>{{ number_format($t['hours'], 1, ',', ' ') }}</strong><span>heures</span></div></div>
        <div class="col-6 col-lg"><div class="mbr-kpi bg-white shadow-sm"><strong>{{ $t['regularity'] !== null ? $t['regularity'] . ' %' : '–' }}</strong><span>régularité</span></div></div>
        <div class="col-12 col-lg"><div class="mbr-kpi bg-white shadow-sm"><strong>{{ $t['effort'] !== null ? number_format($t['effort'], 1, ',', ' ') . '/10' : '–' }}</strong><span>ressenti moyen</span></div></div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Volume par semaine --}}
        <div class="col-lg-8">
            <section class="card border-0 shadow-sm h-100" aria-labelledby="pg-weeks">
                <div class="card-body p-4">
                    <h2 id="pg-weeks" class="h5 mb-1">Kilomètres par semaine</h2>
                    <p class="small text-muted mb-3">Le chiffre sous chaque barre indique le nombre de séances.</p>
                    <div class="pg-bars" role="list">
                        @foreach ($stats['weeks'] as $w)
                            <div class="pg-bar-col" role="listitem" title="Semaine du {{ $w['label'] }} : {{ $w['km'] }} km, {{ $w['sessions'] }} séance(s)">
                                <span class="pg-bar-value">{{ $w['km'] > 0 ? rtrim(rtrim(number_format($w['km'], 1, ',', ''), '0'), ',') : '' }}</span>
                                <span class="pg-bar" style="height: {{ round(100 * $w['km'] / $maxKm) }}%"></span>
                                <span class="pg-bar-count">{{ $w['sessions'] }}</span>
                                <span class="pg-bar-label">{{ $w['label'] }}</span>
                                <span class="visually-hidden">Semaine du {{ $w['label'] }} : {{ $w['km'] }} km, {{ $w['sessions'] }} séance(s)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        {{-- Objectifs --}}
        <div class="col-lg-4">
            <section class="card border-0 shadow-sm h-100" aria-labelledby="pg-obj">
                <div class="card-body p-4">
                    <h2 id="pg-obj" class="h5 mb-3">Objectifs des séances</h2>
                    @if ($objTotal === 0)
                        <p class="text-muted small mb-0">Indiquez si l'objectif est atteint en complétant vos séances.</p>
                    @else
                        @foreach ([['exceeded', 'Dépassés', 'bg-success'], ['achieved', 'Atteints', 'bg-primary'], ['not_achieved', 'Non atteints', 'bg-warning']] as [$key, $label, $color])
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small"><span>{{ $label }}</span><strong>{{ $stats['objectives'][$key] }}</strong></div>
                                <div class="progress" style="height: 8px;" role="progressbar" aria-label="{{ $label }}"
                                     aria-valuenow="{{ $stats['objectives'][$key] }}" aria-valuemin="0" aria-valuemax="{{ $objTotal }}">
                                    <div class="progress-bar {{ $color }}" style="width: {{ round(100 * $stats['objectives'][$key] / $objTotal) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                    @if ($t['missed'] > 0)
                        <p class="small text-muted mb-0 mt-3"><i class="fas fa-info-circle me-1" aria-hidden="true"></i>{{ $t['missed'] }} séance(s) prévue(s) non réalisée(s) ou annulée(s).</p>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Ressenti par semaine --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100" aria-labelledby="pg-effort">
                <div class="card-body p-4">
                    <h2 id="pg-effort" class="h5 mb-1">Ressenti de l'effort</h2>
                    <p class="small text-muted mb-3">Moyenne par semaine, de 1 (facile) à 10 (très dur).</p>
                    <div class="pg-bars pg-bars--small" role="list">
                        @foreach ($stats['weeks'] as $w)
                            <div class="pg-bar-col" role="listitem" title="Semaine du {{ $w['label'] }} : {{ $w['effort'] ?? '–' }}/10">
                                <span class="pg-bar-value">{{ $w['effort'] !== null ? number_format($w['effort'], 1, ',', '') : '' }}</span>
                                <span class="pg-bar pg-bar--effort {{ ($w['effort'] ?? 0) >= 8 ? 'is-hard' : '' }}" style="height: {{ $w['effort'] ? $w['effort'] * 10 : 0 }}%"></span>
                                <span class="pg-bar-label">{{ $w['label'] }}</span>
                                <span class="visually-hidden">Semaine du {{ $w['label'] }} : {{ $w['effort'] ?? 'aucune donnée' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        {{-- Bilan par mois --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100" aria-labelledby="pg-months">
                <div class="card-body p-4">
                    <h2 id="pg-months" class="h5 mb-3">Bilan des {{ \App\Services\TrainingProgressService::MONTHS }} derniers mois</h2>
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th scope="col">Mois</th><th scope="col" class="text-end">Séances</th><th scope="col" class="text-end">Km</th><th scope="col" class="text-end">Heures</th><th scope="col" class="w-25"><span class="visually-hidden">Volume</span></th></tr></thead>
                        <tbody>
                            @foreach ($stats['months'] as $m)
                                <tr>
                                    <th scope="row" class="fw-normal">{{ $m['label'] }}</th>
                                    <td class="text-end">{{ $m['sessions'] }}</td>
                                    <td class="text-end">{{ number_format($m['km'], 1, ',', ' ') }}</td>
                                    <td class="text-end">{{ number_format($m['hours'], 1, ',', ' ') }}</td>
                                    <td><div class="progress" style="height: 6px;" aria-hidden="true"><div class="progress-bar" style="width: {{ round(100 * $m['km'] / $maxMonthKm) }}%"></div></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4">
        {{-- Par discipline --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100" aria-labelledby="pg-disc">
                <div class="card-body p-4">
                    <h2 id="pg-disc" class="h5 mb-3">Par discipline</h2>
                    @forelse ($stats['disciplines'] as $d)
                        <div class="d-flex justify-content-between align-items-center py-2 {{ $loop->first ? '' : 'border-top' }}">
                            <span class="fw-semibold">{{ $d['name'] }}</span>
                            <span class="small text-muted">{{ $d['sessions'] }} séance(s) · {{ number_format($d['km'], 1, ',', ' ') }} km · {{ number_format($d['hours'], 1, ',', ' ') }} h</span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aucune séance sur la période.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Douleurs signalées --}}
        <div class="col-lg-6">
            <section class="card border-0 shadow-sm h-100" aria-labelledby="pg-pain">
                <div class="card-body p-4">
                    <h2 id="pg-pain" class="h5 mb-3"><i class="fas fa-notes-medical text-danger me-2" aria-hidden="true"></i>Douleurs et gênes signalées</h2>
                    @forelse ($stats['pains'] as $p)
                        <div class="py-2 {{ $loop->first ? '' : 'border-top' }}">
                            <small class="text-muted">{{ $p['date']->format('d/m/Y') }} · <a href="{{ route('user.calendar.show', $p['id']) }}">{{ $p['title'] }}</a></small>
                            <div>{{ \Illuminate\Support\Str::limit($p['pain'], 140) }}</div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aucune douleur signalée. 👍</p>
                    @endforelse
                    @if (count($stats['pains']) >= 3)
                        <p class="small text-danger mt-3 mb-0">Plusieurs gênes récentes : pensez à alléger la charge et à consulter si elles persistent.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endif
@endsection
