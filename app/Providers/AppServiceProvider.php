<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\HomeController;
use App\Models\Post;
use App\Services\SiteStatsService;
use Illuminate\Support\Facades\View;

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

        // Vider les caches des pages publiques dès qu'un contenu affiché est modifié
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

        $forgetCaches = function () {
            Cache::forget(HomeController::CACHE_KEY);
            Cache::forget(SiteStatsService::CACHE_KEY);
            Cache::forget('tools.latest_posts');
        };

        foreach ($homeModels as $model) {
            $model::saved($forgetCaches);
            $model::deleted($forgetCaches);
        }

        // Pages d'outils : les 3 derniers articles publiés, partagés par toutes les vues public.tools.*
        View::composer('public.tools.*', function ($view) {
            $view->with('latestPosts', Cache::remember('tools.latest_posts', now()->addMinutes(10), function () {
                return Post::published()
                    ->with('category')
                    ->orderBy('published_at', 'desc')
                    ->limit(3)
                    ->get();
            }));
        });
    }
}
