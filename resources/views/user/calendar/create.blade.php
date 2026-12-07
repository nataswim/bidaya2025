@extends('layouts.user')

@section('title', 'Planifier une activité')

@section('content')
<div class="container-lg py-5">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('user.calendar.index') }}">Calendrier</a></li>
                    <li class="breadcrumb-item active">Planifier une activité</li>
                </ol>
            </nav>
            <h1 class="fw-bold mb-2">📅 Planifier une activité</h1>
            <p class="text-muted">Organisez votre entraînement, ou enregistrez une séance déjà faite</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            @php $alreadyDone = (bool) old('already_done', request('mode') === 'done'); @endphp
            <form action="{{ route('user.calendar.store') }}" method="POST" id="eventCreateForm">
                @csrf

                {{-- Choix : planifier une séance à venir ou enregistrer une séance déjà réalisée --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-3">
                        <div class="btn-group w-100" role="group" aria-label="Type d'enregistrement">
                            <input type="radio" class="btn-check" name="already_done" id="mode-plan" value="0" autocomplete="off" @checked(! $alreadyDone)>
                            <label class="btn btn-outline-primary" for="mode-plan"><i class="fas fa-calendar-plus me-2" aria-hidden="true"></i>Planifier une séance</label>
                            <input type="radio" class="btn-check" name="already_done" id="mode-done" value="1" autocomplete="off" @checked($alreadyDone)>
                            <label class="btn btn-outline-primary" for="mode-done"><i class="fas fa-check-circle me-2" aria-hidden="true"></i>J'ai déjà fait cette séance</label>
                        </div>
                    </div>
                </div>

                <!-- Pré-remplissage si lié à un contenu -->
                @if(request('linkable_type') && request('linkable_id'))
                <input type="hidden" name="linkable_type" value="{{ request('linkable_type') }}">
                <input type="hidden" name="linkable_id" value="{{ request('linkable_id') }}">

                <div class="alert alert-info mb-4">
                    <i class="fas fa-link me-2"></i>
                    Cette activité sera liée à : <strong>{{ request('linkable_title') }}</strong>
                </div>
                @endif

                <!-- Informations générales -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informations générales</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Discipline</label>
                                <input type="text" name="discipline" class="form-control @error('discipline') is-invalid @enderror"
                                    value="{{ old('discipline', request('discipline')) }}"
                                    placeholder="Ex: Course à pied, Natation, Musculation...">
                                <small class="text-muted">Sport ou activité pratiquée</small>
                                @error('discipline')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Titre de l'activité <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                                    value="{{ old('title', request('title')) }}"
                                    required maxlength="200"
                                    placeholder="Ex: Séance jambes, Course matinale...">
                                @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Type d'activité <span class="text-danger">*</span></label>
                                <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                                    <option value="">Sélectionner un type</option>
                                    <option value="entrainement" {{ old('type', request('type')) == 'entrainement' ? 'selected' : '' }}>
                                        🏋️ Entraînement
                                    </option>
                                    <option value="rendez-vous" {{ old('type') == 'rendez-vous' ? 'selected' : '' }}>
                                        📅 Rendez-vous
                                    </option>
                                    <option value="stage" {{ old('type') == 'stage' ? 'selected' : '' }}>
                                        🍽️ Stage
                                    </option>
                                    <option value="competition" {{ old('type') == 'competition' ? 'selected' : '' }}>
                                        💊 Compétition
                                    </option>
                                    <option value="autres" {{ old('type') == 'autres' ? 'selected' : '' }}>
                                        📝 Autres
                                    </option>
                                </select>
                                @error('type')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Objectif</label>
                                <input type="text" name="objective" class="form-control @error('objective') is-invalid @enderror"
                                    value="{{ old('objective') }}"
                                    placeholder="Ex: Améliorer endurance, Gagner en force...">
                                @error('objective')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Date & Lieu -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Date & Lieu</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" name="event_date" class="form-control @error('event_date') is-invalid @enderror"
                                    value="{{ old('event_date', now()->format('Y-m-d')) }}" required>
                                @error('event_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Heure <span class="text-danger">*</span></label>
                                <input type="time" name="event_time" class="form-control @error('event_time') is-invalid @enderror"
                                    value="{{ old('event_time', '14:00') }}" required>
                                @error('event_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Lieu</label>
                                <input type="text" name="location" class="form-control @error('location') is-invalid @enderror"
                                    value="{{ old('location') }}"
                                    placeholder="Ex: Salle de sport, Parc...">
                                @error('location')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Détails -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Détails</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control @error('description') is-invalid @enderror"
                                rows="3" placeholder="Décrivez votre activité...">{{ old('description') }}</textarea>
                            @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Remarques</label>
                            <textarea name="remarks" class="form-control @error('remarks') is-invalid @enderror"
                                rows="2" placeholder="Notes personnelles...">{{ old('remarks') }}</textarea>
                            @error('remarks')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Matériel nécessaire</label>
                            <input type="text" name="material" class="form-control @error('material') is-invalid @enderror"
                                value="{{ old('material') }}"
                                placeholder="Ex: Chaussures trail, ceinture, élastiques...">
                            <small class="text-muted">Équipement à prévoir pour cette activité</small>
                            @error('material')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Durée et distance prévues (champs guidés) --}}
                        @include('user.calendar.partials.measure-fields', ['prefix' => 'planned', 'label' => 'prévue'])
                    </div>
                </div>



                {{-- Résultat (seulement pour une séance déjà réalisée) --}}
                <div class="card border-0 shadow-sm mb-4" id="done-fields" @if (! $alreadyDone) hidden @endif>
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2" aria-hidden="true"></i>Résultat de la séance</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="effort_feeling">Ressenti de l'effort (1 à 10) <span class="text-danger">*</span></label>
                                <select name="effort_feeling" id="effort_feeling" class="form-select @error('effort_feeling') is-invalid @enderror">
                                    <option value="">Sélectionner</option>
                                    @foreach ([1 => 'Très facile', 2 => 'Facile', 3 => 'Assez facile', 4 => 'Léger', 5 => 'Modéré', 6 => 'Un peu dur', 7 => 'Dur', 8 => 'Très dur', 9 => 'Extrêmement dur', 10 => 'Effort maximal'] as $note => $texte)
                                        <option value="{{ $note }}" @selected((string) old('effort_feeling') === (string) $note)>{{ $note }} - {{ $texte }}</option>
                                    @endforeach
                                </select>
                                @error('effort_feeling')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="objective_achieved">Objectif <span class="text-danger">*</span></label>
                                <select name="objective_achieved" id="objective_achieved" class="form-select @error('objective_achieved') is-invalid @enderror">
                                    <option value="">Sélectionner</option>
                                    <option value="not_achieved" @selected(old('objective_achieved') === 'not_achieved')>❌ Non atteint</option>
                                    <option value="achieved" @selected(old('objective_achieved') === 'achieved')>✅ Atteint</option>
                                    <option value="exceeded" @selected(old('objective_achieved') === 'exceeded')>🎯 Dépassé</option>
                                </select>
                                @error('objective_achieved')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            @include('user.calendar.partials.measure-fields', ['prefix' => 'actual', 'label' => 'réelle'])
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="weather_conditions">Conditions météo</label>
                                <select name="weather_conditions" id="weather_conditions" class="form-select">
                                    <option value="">Sélectionner</option>
                                    @foreach (['sunny' => '☀️ Ensoleillé', 'cloudy' => '☁️ Nuageux', 'rainy' => '🌧️ Pluie', 'windy' => '💨 Vent', 'cold' => '❄️ Froid', 'hot' => '🔥 Chaud'] as $value => $texte)
                                        <option value="{{ $value }}" @selected(old('weather_conditions') === $value)>{{ $texte }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pain_discomfort">Douleurs / gênes</label>
                                <input type="text" name="pain_discomfort" id="pain_discomfort" class="form-control" value="{{ old('pain_discomfort') }}"
                                       placeholder="Ex : légère gêne au genou droit">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lier à un contenu (si pas déjà pré-rempli) -->
                @if(!request('linkable_type'))

                <!-- LIER À UN CONTENU AVEC CHECKBOXES -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-link me-2"></i>Lier à un contenu (optionnel)</h5>
                    </div>
                    <div class="card-body p-4">
                        <!-- Onglets -->
                        <ul class="nav nav-tabs mb-4" id="contentTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="workout-tab" data-bs-toggle="tab" data-bs-target="#workout-panel"
                                    type="button" role="tab">
                                    <i class="fas fa-dumbbell me-1"></i>Séance d'entraînement
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="exercice-tab" data-bs-toggle="tab" data-bs-target="#exercice-panel"
                                    type="button" role="tab">
                                    <i class="fas fa-running me-1"></i>Exercices
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content" id="contentTabsContent">
                            <!-- PANEL 1 : WORKOUT -->
                            <div class="tab-pane fade show active" id="workout-panel" role="tabpanel">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Section</label>
                                        <select id="workout_section" class="form-select">
                                            <option value="">Choisir une section</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Catégorie</label>
                                        <select id="workout_category" class="form-select" disabled>
                                            <option value="">Choisir une catégorie</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Conteneur des séances (checkboxes) -->
                                <div id="workouts-container" class="mt-3">
                                    <p class="text-muted">Sélectionnez une section et une catégorie</p>
                                </div>
                            </div>

                            <!-- PANEL 2 : EXERCICES -->
                            <div class="tab-pane fade" id="exercice-panel" role="tabpanel">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Catégorie d'exercices</label>
                                        <select id="exercice_category" class="form-select">
                                            <option value="">Tous les exercices</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Conteneur des exercices (checkboxes) -->
                                <div id="exercices-container" class="mt-3">
                                    <p class="text-muted">Chargement...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>




                @endif





                <!-- Actions -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex gap-2 justify-content-between">
                            <a href="{{ route('user.calendar.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i>Annuler
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg" id="eventSubmit">
                                <i class="fas fa-calendar-check me-2"></i><span>{{ $alreadyDone ? 'Enregistrer la séance' : 'Planifier l\'activité' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.workout-card, .exercice-card {
    transition: all 0.2s ease;
}

.workout-card:hover, .exercice-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.workout-card.border-primary {
    border-width: 2px !important;
}

.exercice-card.border-success {
    border-width: 2px !important;
}
</style>


@endsection


@push('scripts')
<script src="{{ asset('js/calendar-create.js') }}"></script>
<script>
// Afficher le bloc « Résultat » quand la séance est déjà réalisée
document.addEventListener('DOMContentLoaded', function () {
    const done = document.getElementById('mode-done');
    const block = document.getElementById('done-fields');
    const label = document.querySelector('#eventSubmit span');
    const refresh = () => {
        block.hidden = !done.checked;
        label.textContent = done.checked ? 'Enregistrer la séance' : "Planifier l'activité";
    };
    document.querySelectorAll('input[name="already_done"]').forEach(r => r.addEventListener('change', refresh));
});
</script>
@endpush