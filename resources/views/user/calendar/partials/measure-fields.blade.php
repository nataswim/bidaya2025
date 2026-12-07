{{--
    Champs guidés durée (heures + minutes) et distance (valeur + unité).
    Paramètres : $prefix (planned | actual), $label (« prévue » / « réelle »), $duration et $distance (texte existant, facultatifs).
    Le texte enregistré est construit par App\Http\Requests\User\Concerns\MergesTrainingMeasures.
--}}
@php
    $d = \App\Support\TrainingMeasures::splitDuration($duration ?? null);
    $dist = \App\Support\TrainingMeasures::splitDistance($distance ?? null);
    $uid = $prefix . '-' . \Illuminate\Support\Str::random(4);
@endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="{{ $uid }}-h">Durée {{ $label }}</label>
        <div class="input-group">
            <input type="number" inputmode="numeric" min="0" max="48" step="1" id="{{ $uid }}-h" name="{{ $prefix }}_duration_h"
                   class="form-control @error($prefix . '_duration_h') is-invalid @enderror" value="{{ old($prefix . '_duration_h', $d['h']) }}" placeholder="0">
            <span class="input-group-text">h</span>
            <input type="number" inputmode="numeric" min="0" max="59" step="1" name="{{ $prefix }}_duration_min" aria-label="Minutes"
                   class="form-control @error($prefix . '_duration_min') is-invalid @enderror" value="{{ old($prefix . '_duration_min', $d['min']) }}" placeholder="0">
            <span class="input-group-text">min</span>
        </div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $uid }}-dist">Distance {{ $label }}</label>
        <div class="input-group">
            <input type="number" inputmode="decimal" min="0" step="any" id="{{ $uid }}-dist" name="{{ $prefix }}_distance_value"
                   class="form-control @error($prefix . '_distance_value') is-invalid @enderror" value="{{ old($prefix . '_distance_value', $dist['value']) }}" placeholder="0">
            <select name="{{ $prefix }}_distance_unit" class="form-select flex-grow-0 w-auto" aria-label="Unité de distance">
                @foreach (\App\Support\TrainingMeasures::UNITS as $value => $text)
                    <option value="{{ $value }}" @selected(old($prefix . '_distance_unit', $dist['unit']) === $value)>{{ $text }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
