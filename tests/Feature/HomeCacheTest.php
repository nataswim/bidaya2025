<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Models\Exercice;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Vérifie le cache de la page d'accueil (lot 11).
 */
class HomeCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_d_accueil_s_affiche_et_met_ses_donnees_en_cache(): void
    {
        $this->get('/')->assertOk();

        $this->assertTrue(Cache::has(HomeController::CACHE_KEY));
    }

    public function test_la_deuxieme_visite_ne_refait_pas_les_requetes(): void
    {
        $this->get('/')->assertOk();

        DB::enableQueryLog();
        $this->get('/')->assertOk();

        $requetesContenu = collect(DB::getQueryLog())->filter(fn ($q) => preg_match(
            '/from `(posts|fiches|workouts|downloadables|exercices|workout_sections|fiches_categories|download_categories)`/',
            $q['query']
        ));

        $this->assertCount(0, $requetesContenu);
    }

    public function test_modifier_un_contenu_vide_le_cache(): void
    {
        Cache::put(HomeController::CACHE_KEY, ['test' => true], 600);

        // Simule l'enregistrement d'un article
        event('eloquent.saved: ' . Post::class, new Post());
        $this->assertFalse(Cache::has(HomeController::CACHE_KEY));

        Cache::put(HomeController::CACHE_KEY, ['test' => true], 600);

        // Simule la suppression d'un exercice
        event('eloquent.deleted: ' . Exercice::class, new Exercice());
        $this->assertFalse(Cache::has(HomeController::CACHE_KEY));
    }
}
