{{-- Bloc du tableau de bord membre (voir user/dashboard.blade.php) --}}
{{-- Ma semaine (premium, éditeur, admin) --}}
@if ($week)
    <section class="card border-0 shadow-sm mb-4" aria-labelledby="mbr-week">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 id="mbr-week" class="h5 mb-0"><i class="fas fa-calendar-week text-primary me-2" aria-hidden="true"></i>Ma semaine</h2>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('user.calendar.create', ['mode' => 'done']) }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1" aria-hidden="true"></i>Enregistrer une séance
                    </a>
                    <a href="{{ route('user.calendar.index') }}" class="btn btn-outline-primary btn-sm">Mon calendrier</a>
                    <a href="{{ route('user.progress') }}" class="btn btn-outline-primary btn-sm">Mes progrès</a>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-4">
                    <div class="mbr-kpi"><strong>{{ $week['plannedCount'] }}</strong><span>prévue(s) cette semaine</span></div>
                </div>
                <div class="col-4">
                    <div class="mbr-kpi mbr-kpi--ok"><strong>{{ $week['doneCount'] }}</strong><span>réalisée(s) cette semaine</span></div>
                </div>
                <div class="col-4">
                    <a href="{{ route('user.calendar.index') }}" class="mbr-kpi {{ $week['toComplete'] ? 'mbr-kpi--warn' : '' }} text-decoration-none">
                        <strong>{{ $week['toComplete'] }}</strong><span>à compléter</span>
                    </a>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <div class="mbr-line">
                        <span class="mbr-line-label">Prochaine activité</span>
                        @if ($week['next'])
                            <a href="{{ route('user.calendar.show', $week['next']) }}" class="fw-semibold text-decoration-none">{{ $week['next']->title }}</a>
                            <small class="text-muted d-block">{{ $week['next']->formatted_date }} · {{ $week['next']->formatted_time }}</small>
                        @else
                            <span class="text-muted">Aucune activité prévue.</span>
                            <a href="{{ route('user.calendar.create') }}" class="d-block small">Planifier ma prochaine séance</a>
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mbr-line">
                        <span class="mbr-line-label">Plan en cours</span>
                        @if ($week['activePlan'] && $week['activePlan']->plan)
                            <a href="{{ route('user.training.show', $week['activePlan']->plan) }}" class="fw-semibold text-decoration-none">{{ $week['activePlan']->plan->titre }}</a>
                            <div class="progress mt-2" role="progressbar" aria-label="Progression du plan"
                                 aria-valuenow="{{ $week['activePlan']->progression_pourcentage }}" aria-valuemin="0" aria-valuemax="100" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ (int) $week['activePlan']->progression_pourcentage }}%"></div>
                            </div>
                        @else
                            <span class="text-muted">Aucun plan suivi.</span>
                            <a href="{{ route('user.training.index') }}" class="d-block small">Choisir un plan d'entraînement</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
