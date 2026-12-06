<?php

namespace App\Http\Requests\User;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'une activité du calendrier
 */
class SaveEventRequest extends FormRequest
{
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
        ];
    }
}
