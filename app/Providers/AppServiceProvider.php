<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\HomeController;
use App\Services\SiteStatsService;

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

        // E-mail de réinitialisation du mot de passe en français
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expire = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Réinitialisation de votre mot de passe')
                ->greeting('Bonjour,')
                ->line('Vous recevez cet e-mail car une réinitialisation du mot de passe a été demandée pour votre compte.')
                ->action('Choisir un nouveau mot de passe', $url)
                ->line("Ce lien est valable {$expire} minutes.")
                ->line('Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement cet e-mail.')
                ->salutation('L\'équipe ' . config('app.name'));
        });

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
        };

        foreach ($homeModels as $model) {
            $model::saved($forgetCaches);
            $model::deleted($forgetCaches);
        }
    }
}
