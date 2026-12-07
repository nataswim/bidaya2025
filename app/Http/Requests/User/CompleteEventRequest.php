<?php

namespace App\Http\Requests\User;

use App\Http\Requests\User\Concerns\MergesTrainingMeasures;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Finalisation d'une activité après sa réalisation
 */
class CompleteEventRequest extends FormRequest
{
    use MergesTrainingMeasures;

    protected function prepareForValidation(): void
    {
        $this->mergeTrainingMeasures('actual');
    }

    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user->hasRole('user') && !$user->hasRole('editor') && !$user->hasRole('admin')) {
            abort(403, 'Cette fonctionnalité est réservée aux membres premium');
        }

        $event = $this->route('event');

        if ($event instanceof Event && (int) $event->user_id !== (int) $user->id) {
            abort(403);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'effort_feeling' => 'required|integer|min:1|max:10',
            'objective_achieved' => 'required|in:not_achieved,achieved,exceeded',
            'actual_duration' => 'nullable|string|max:50',
            'actual_distance' => 'nullable|string|max:50',
            'weather_conditions' => 'nullable|in:sunny,cloudy,rainy,windy,cold,hot',
            'pain_discomfort' => 'nullable|string',
        ] + $this->trainingMeasureRules('actual');
    }
}
