<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Services\SiteStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Données des pages Fonctionnalités, Guide et Outils fournies par les contrôleurs (lot 16).
 */
class PublicPagesDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_fonctionnalites_recoit_les_compteurs(): void
    {
        $this->get(route('features'))
            ->assertOk()
            ->assertViewHas('exercicesCount', 0)
            ->assertViewHas('fichesCount', 0);
    }

    public function test_la_page_guide_recoit_les_compteurs(): void
    {
        $this->get(route('guide'))
            ->assertOk()
            ->assertViewHas('totalExercices', 0)
            ->assertViewHas('publicFiches', 0);
    }

    public function test_une_page_outil_recoit_les_derniers_articles(): void
    {
        $this->get(route('tools.bmi'))
            ->assertOk()
            ->assertViewHas('latestPosts');
    }

    public function test_la_page_calculateur_1rm_s_affiche(): void
    {
        $this->get(route('tools.onermcalculator'))->assertOk();
    }

    public function test_modifier_un_contenu_vide_les_caches_des_pages_publiques(): void
    {
        Cache::put(SiteStatsService::CACHE_KEY, ['test' => true], 600);
        Cache::put('tools.latest_posts', collect(), 600);

        event('eloquent.saved: ' . Post::class, new Post());

        $this->assertFalse(Cache::has(SiteStatsService::CACHE_KEY));
        $this->assertFalse(Cache::has('tools.latest_posts'));
    }
}
