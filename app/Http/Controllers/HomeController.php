<?php

namespace App\Http\Controllers;

use App\Models\DownloadCategory;
use App\Models\Downloadable;
use App\Models\Exercice;
use App\Models\Fiche;
use App\Models\FichesCategory;
use App\Models\Post;
use App\Models\Workout;
use App\Models\WorkoutSection;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /**
     * Clé du cache de la page d'accueil (vidée à chaque modification de contenu, voir AppServiceProvider)
     */
    public const CACHE_KEY = 'home.data';

    public function __invoke()
    {
        $data = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
            return [
                // Derniers contenus, avec leurs catégories chargées en une seule requête
                'recentArticles' => Post::published()
                    ->with('category')
                    ->orderBy('published_at', 'desc')
                    ->limit(4)
                    ->get(),

                'recentFiches' => Fiche::where('is_published', true)
                    ->where('visibility', 'public')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->with('category')
                    ->orderBy('created_at', 'desc')
                    ->limit(4)
                    ->get(),

                'recentWorkouts' => Workout::with(['categories.section'])
                    ->orderBy('created_at', 'desc')
                    ->limit(4)
                    ->get(),

                'recentDownloads' => Downloadable::with('category')
                    ->where('status', 'active')
                    ->orderBy('created_at', 'desc')
                    ->limit(4)
                    ->get(),

                'recentExercices' => Exercice::where('is_active', true)
                    ->orderBy('created_at', 'desc')
                    ->limit(4)
                    ->get(),

                // Compteurs
                'workoutSectionsCount' => WorkoutSection::where('is_active', true)->count(),
                'workoutsCount' => Workout::count(),
                'exercicesCount' => Exercice::where('is_active', true)->count(),
                'fichesCount' => Fiche::where('is_published', true)->where('visibility', 'public')->count(),
                'fichesCategoriesCount' => FichesCategory::where('is_active', true)->count(),
                'totalDownloads' => Downloadable::where('status', 'active')->count(),
                'downloadCategoriesCount' => DownloadCategory::where('status', 'active')->count(),
            ];
        });

        return view('public.home', $data);
    }
}
