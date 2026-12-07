<?php

namespace App\Http\Requests\User;

use App\Http\Requests\User\Concerns\MergesTrainingMeasures;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'une activité du calendrier.
 * En création, « already_done » enregistre directement une séance déjà réalisée (avec son résultat).
 */
class SaveEventRequest extends FormRequest
{
    use MergesTrainingMeasures;

    protected function prepareForValidation(): void
    {
        $this->mergeTrainingMeasures('planned');
        $this->mergeTrainingMeasures('actual');
    }

    public function authorize(): bool
    {
        $user = $this->user();

        // Calendrier réservé aux membres premium (et aux éditeurs/admins)
        if (!$user->hasRole('user') && !$user->hasRole('editor') && !$user->hasRole('admin')) {
            abort(403, 'Cette fonctionnalité est réservée aux membres premium');
        }

        // En modification : uniquement ses propres activités
        $event = $this->route('event');

        if ($event instanceof Event && (int) $event->user_id !== (int) $user->id) {
            abort(403);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'discipline' => 'nullable|string|max:200',
            'title' => 'required|string|max:200',
            'objective' => 'nullable|string|max:200',
            'type' => 'required|in:entrainement,rendez-vous,stage,competition,autres',
            'event_date' => 'required|date',
            'event_time' => 'required|date_format:H:i',
            'location' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string',
            'material' => 'nullable|string',
            'planned_duration' => 'nullable|string|max:50',
            'planned_distance' => 'nullable|string|max:50',

            // Contenus liés
            'workout_id' => 'nullable|exists:workouts,id',
            'exercice_ids' => 'nullable|array',
            'exercice_ids.*' => 'exists:exercices,id',

            // Séance déjà réalisée : résultat saisi en même temps
            'already_done' => 'nullable|boolean',
            'effort_feeling' => 'nullable|required_if:already_done,1|integer|min:1|max:10',
            'objective_achieved' => 'nullable|required_if:already_done,1|in:not_achieved,achieved,exceeded',
            'actual_duration' => 'nullable|string|max:50',
            'actual_distance' => 'nullable|string|max:50',
            'weather_conditions' => 'nullable|in:sunny,cloudy,rainy,windy,cold,hot',
            'pain_discomfort' => 'nullable|string',
        ] + $this->trainingMeasureRules('planned') + $this->trainingMeasureRules('actual');
    }

    public function messages(): array
    {
        return [
            'effort_feeling.required_if' => 'Indiquez votre ressenti de l\'effort.',
            'objective_achieved.required_if' => 'Indiquez si l\'objectif est atteint.',
        ];
    }

    /** Champs du résultat d'une séance réalisée */
    public const RESULT_FIELDS = ['effort_feeling', 'objective_achieved', 'actual_duration', 'actual_distance', 'weather_conditions', 'pain_discomfort'];
}
