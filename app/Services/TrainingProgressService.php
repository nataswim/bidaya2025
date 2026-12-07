<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Statistiques de progression d'un membre, calculées à partir de ses activités du calendrier
 * (durée et distance réelles, ressenti, objectif atteint, douleurs). Aucune donnée n'est modifiée.
 *
 * Durée et distance sont saisies en texte libre (« 1h25 », « 10.5 km », « 2500 m ») :
 * elles sont converties en minutes et en kilomètres ; une saisie illisible est ignorée.
 */
class TrainingProgressService
{
    /** Nombre de semaines affichées */
    public const WEEKS = 12;

    /** Nombre de mois affichés */
    public const MONTHS = 6;

    public function forUser(User $user): array
    {
        $today = CarbonImmutable::today();
        $firstWeek = $today->startOfWeek()->subWeeks(self::WEEKS - 1);
        $firstMonth = $today->startOfMonth()->subMonths(self::MONTHS - 1);
        $from = $firstWeek->min($firstMonth);

        $events = Event::forUser($user->id)
            ->where('event_date', '>=', $from->toDateString())
            ->where('event_date', '<=', $today->endOfWeek()->toDateString())
            ->get(['id', 'title', 'discipline', 'type', 'event_date', 'event_time', 'status', 'effort_feeling',
                'objective_achieved', 'actual_duration', 'actual_distance', 'pain_discomfort']);

        $done = $events->where('status', 'completed')->map(fn (Event $e) => $this->measure($e));
        $doneInWeeks = $done->filter(fn ($e) => $e['date']->gte($firstWeek));

        // Séances prévues dont la date est passée sans être complétées, ou annulées
        $missed = $events->filter(fn (Event $e) => $e->event_date->gte($firstWeek) && (
            $e->status === 'cancelled' || ($e->status === 'planned' && $e->event_date->lt($today))
        ))->count();

        return [
            'totals' => [
                'sessions' => $doneInWeeks->count(),
                'km' => round($doneInWeeks->sum('km'), 1),
                'hours' => round($doneInWeeks->sum('minutes') / 60, 1),
                'effort' => $this->average($doneInWeeks->pluck('effort')),
                'regularity' => ($doneInWeeks->count() + $missed) > 0
                    ? (int) round(100 * $doneInWeeks->count() / ($doneInWeeks->count() + $missed))
                    : null,
                'missed' => $missed,
            ],
            'weeks' => $this->weeks($done, $firstWeek),
            'months' => $this->months($done, $firstMonth),
            'disciplines' => $this->disciplines($doneInWeeks),
            'objectives' => [
                'exceeded' => $doneInWeeks->where('objective', 'exceeded')->count(),
                'achieved' => $doneInWeeks->where('objective', 'achieved')->count(),
                'not_achieved' => $doneInWeeks->where('objective', 'not_achieved')->count(),
            ],
            'pains' => $done->filter(fn ($e) => filled($e['pain']))->sortByDesc('date')->take(5)->values(),
            'hasData' => $done->isNotEmpty(),
        ];
    }

    /** Valeurs utiles d'une activité réalisée */
    private function measure(Event $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'discipline' => filled($event->discipline) ? trim($event->discipline) : 'Autre',
            'date' => CarbonImmutable::parse($event->event_date),
            'minutes' => self::parseMinutes($event->actual_duration),
            'km' => self::parseKilometers($event->actual_distance),
            'effort' => $event->effort_feeling,
            'objective' => $event->objective_achieved,
            'pain' => $event->pain_discomfort,
        ];
    }

    /** Totaux par semaine (de la plus ancienne à la plus récente) */
    private function weeks(Collection $done, CarbonImmutable $firstWeek): array
    {
        $weeks = [];
        for ($i = 0; $i < self::WEEKS; $i++) {
            $start = $firstWeek->addWeeks($i);
            $items = $done->filter(fn ($e) => $e['date']->between($start, $start->endOfWeek()));
            $weeks[] = [
                'label' => $start->format('d/m'),
                'sessions' => $items->count(),
                'km' => round($items->sum('km'), 1),
                'minutes' => (int) $items->sum('minutes'),
                'effort' => $this->average($items->pluck('effort')),
            ];
        }

        return $weeks;
    }

    /** Totaux par mois */
    private function months(Collection $done, CarbonImmutable $firstMonth): array
    {
        $months = [];
        for ($i = 0; $i < self::MONTHS; $i++) {
            $start = $firstMonth->addMonths($i);
            $items = $done->filter(fn ($e) => $e['date']->between($start, $start->endOfMonth()));
            $months[] = [
                'label' => ucfirst($start->translatedFormat('M Y')),
                'sessions' => $items->count(),
                'km' => round($items->sum('km'), 1),
                'hours' => round($items->sum('minutes') / 60, 1),
            ];
        }

        return $months;
    }

    /** Répartition par discipline */
    private function disciplines(Collection $done): array
    {
        return $done->groupBy('discipline')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'sessions' => $items->count(),
                'km' => round($items->sum('km'), 1),
                'hours' => round($items->sum('minutes') / 60, 1),
            ])
            ->sortByDesc('sessions')->values()->all();
    }

    private function average(Collection $values): ?float
    {
        $values = $values->filter(fn ($v) => $v !== null);

        return $values->isEmpty() ? null : round($values->avg(), 1);
    }

    /**
     * Convertit une durée libre en minutes : « 1h25 », « 1 h », « 85 min », « 85 », « 1:25 », « 1:25:30 ».
     */
    public static function parseMinutes(?string $value): ?int
    {
        $v = str_replace(',', '.', mb_strtolower(trim((string) $value)));
        if ($v === '') {
            return null;
        }

        // h:mm ou h:mm:ss
        if (preg_match('/^(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$/', $v, $m)) {
            return (int) $m[1] * 60 + (int) $m[2] + (int) round(((int) ($m[3] ?? 0)) / 60);
        }

        // nombre seul = minutes
        if (preg_match('/^\d+(\.\d+)?$/', $v)) {
            return (int) round((float) $v);
        }

        $minutes = 0;
        $found = false;
        if (preg_match('/(\d+(?:\.\d+)?)\s*h(?:eures?|rs?)?\s*(\d{1,2})?/', $v, $m)) {
            $minutes += (int) round((float) $m[1] * 60) + (int) ($m[2] ?? 0);
            $found = true;
        }
        if (!$found && preg_match('/(\d+(?:\.\d+)?)\s*(?:min|mn|m\b|\')/', $v, $m)) {
            $minutes += (int) round((float) $m[1]);
            $found = true;
        }

        return $found ? $minutes : null;
    }

    /**
     * Convertit une distance libre en kilomètres : « 10.5 km », « 10km », « 2500 m », « 2,5 km ».
     * Un nombre seul est lu en mètres s'il vaut 100 ou plus (natation), sinon en kilomètres.
     */
    public static function parseKilometers(?string $value): ?float
    {
        $v = str_replace(',', '.', mb_strtolower(trim((string) $value)));
        if (!preg_match('/(\d+(?:\.\d+)?)\s*(km|kilom\S*|m\b|mètres?|metres?)?/u', $v, $m)) {
            return null;
        }

        $number = (float) $m[1];
        $unit = $m[2] ?? '';

        if (str_starts_with($unit, 'k')) {
            return round($number, 2);
        }
        if ($unit !== '' || $number >= 100) {
            return round($number / 1000, 2);
        }

        return round($number, 2);
    }
}
