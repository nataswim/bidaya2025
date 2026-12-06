<?php

namespace App\Services;

use App\Models\DownloadCategory;
use App\Models\Downloadable;
use App\Models\Exercice;
use App\Models\Fiche;
use App\Models\FichesCategory;
use App\Models\Workout;
use App\Models\WorkoutSection;
use Illuminate\Support\Facades\Cache;

/**
 * Compteurs affichés sur l'accueil, la page Fonctionnalités et le Guide.
 * Mis en cache 10 minutes ; le cache est vidé à chaque modification de contenu (voir AppServiceProvider).
 */
class SiteStatsService
{
    public const CACHE_KEY = 'site.stats';

    public function counts(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
            return [
                'workoutSectionsCount' => WorkoutSection::where('is_active', true)->count(),
                'workoutsCount' => Workout::count(),
                'exercicesCount' => Exercice::where('is_active', true)->count(),
                'fichesCount' => Fiche::where('is_published', true)->where('visibility', 'public')->count(),
                'fichesPublishedCount' => Fiche::where('is_published', true)->count(),
                'fichesCategoriesCount' => FichesCategory::where('is_active', true)->count(),
                'totalDownloads' => Downloadable::where('status', 'active')->count(),
                'downloadCategoriesCount' => DownloadCategory::where('status', 'active')->count(),
            ];
        });
    }
}
