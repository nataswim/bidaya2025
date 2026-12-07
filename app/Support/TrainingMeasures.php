<?php

namespace App\Support;

/**
 * Durées et distances des activités : champs guidés (heures / minutes, valeur + unité)
 * enregistrés dans les colonnes texte existantes (« 1h25 », « 45 min », « 10.5 km », « 2500 m »).
 * Les textes produits sont relus par TrainingProgressService pour les statistiques.
 */
class TrainingMeasures
{
    public const UNITS = ['km' => 'km', 'm' => 'mètres'];

    /** « 1h25 », « 2h », « 45 min » ou null */
    public static function formatDuration(mixed $hours, mixed $minutes): ?string
    {
        $total = max(0, (int) $hours) * 60 + max(0, (int) $minutes);

        if ($total === 0) {
            return null;
        }

        $h = intdiv($total, 60);
        $m = $total % 60;

        if ($h === 0) {
            return "{$m} min";
        }

        return $m === 0 ? "{$h}h" : sprintf('%dh%02d', $h, $m);
    }

    /** « 10.5 km », « 2500 m » ou null */
    public static function formatDistance(mixed $value, ?string $unit): ?string
    {
        $number = (float) str_replace(',', '.', (string) $value);

        if ($number <= 0) {
            return null;
        }

        $unit = $unit === 'm' ? 'm' : 'km';
        // Mètres : nombre entier ; kilomètres : jusqu'à 2 décimales, sans zéros inutiles
        $text = $unit === 'm'
            ? (string) (int) round($number)
            : rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');

        return "{$text} {$unit}";
    }

    /** Valeurs pour pré-remplir les champs : ['h' => …, 'min' => …] */
    public static function splitDuration(?string $text): array
    {
        $minutes = \App\Services\TrainingProgressService::parseMinutes($text);

        return $minutes === null ? ['h' => null, 'min' => null] : ['h' => intdiv($minutes, 60), 'min' => $minutes % 60];
    }

    /** Valeurs pour pré-remplir les champs : ['value' => …, 'unit' => 'km' | 'm'] */
    public static function splitDistance(?string $text): array
    {
        $km = \App\Services\TrainingProgressService::parseKilometers($text);

        if ($km === null) {
            return ['value' => null, 'unit' => 'km'];
        }

        // Saisie en mètres (ou moins d'un kilomètre) : affichage en mètres
        $inMeters = preg_match('/\d\s*m(?!\w)|m[eè]tre/u', mb_strtolower((string) $text)) || $km < 1;

        return $inMeters
            ? ['value' => (int) round($km * 1000), 'unit' => 'm']
            : ['value' => rtrim(rtrim(number_format($km, 2, '.', ''), '0'), '.'), 'unit' => 'km'];
    }
}
