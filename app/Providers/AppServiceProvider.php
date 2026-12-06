<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\HomeController;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
       // Configuration de la pagination Bootstrap 5
        Paginator::defaultView('pagination::bootstrap-5');
        Paginator::defaultSimpleView('pagination::simple-bootstrap-5');

        // Vider le cache de la page d'accueil dès qu'un contenu affiché est modifié
        $homeModels = [
            \App\Models\Post::class,
            \App\Models\Category::class,
            \App\Models\Fiche::class,
            \App\Models\FichesCategory::class,
            \App\Models\Workout::class,
            \App\Models\WorkoutCategory::class,
            \App\Models\WorkoutSection::class,
            \App\Models\Exercice::class,
            \App\Models\Downloadable::class,
            \App\Models\DownloadCategory::class,
        ];

        foreach ($homeModels as $model) {
            $model::saved(fn () => Cache::forget(HomeController::CACHE_KEY));
            $model::deleted(fn () => Cache::forget(HomeController::CACHE_KEY));
        }
    }
}
