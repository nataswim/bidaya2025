<?php

namespace App\Http\Requests\User\Concerns;

use App\Support\TrainingMeasures;

/**
 * Transforme les champs guidés (…_duration_h, …_duration_min, …_distance_value, …_distance_unit)
 * en texte pour les colonnes existantes (…_duration, …_distance). Les anciens champs texte restent acceptés.
 */
trait MergesTrainingMeasures
{
    protected function mergeTrainingMeasures(string $prefix): void
    {
        if ($this->hasAny(["{$prefix}_duration_h", "{$prefix}_duration_min"])) {
            $this->merge([
                "{$prefix}_duration" => TrainingMeasures::formatDuration(
                    $this->input("{$prefix}_duration_h"),
                    $this->input("{$prefix}_duration_min")
                ),
            ]);
        }

        if ($this->has("{$prefix}_distance_value")) {
            $this->merge([
                "{$prefix}_distance" => TrainingMeasures::formatDistance(
                    $this->input("{$prefix}_distance_value"),
                    $this->input("{$prefix}_distance_unit")
                ),
            ]);
        }
    }

    /** Règles des champs guidés */
    protected function trainingMeasureRules(string $prefix): array
    {
        return [
            "{$prefix}_duration_h" => 'nullable|integer|min:0|max:48',
            "{$prefix}_duration_min" => 'nullable|integer|min:0|max:59',
            "{$prefix}_distance_value" => 'nullable|numeric|min:0|max:100000',
            "{$prefix}_distance_unit" => 'nullable|in:km,m',
        ];
    }
}
