<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FichesCategory;
use App\Models\WorkoutSection;
use App\Support\PublicMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Lot 43 : menu du site avec les catégories de chaque rubrique, Outils, Veille (catalogue) et recherche.
 */
class PublicMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_menu_liste_les_categories_actives_de_chaque_rubrique(): void
    {
        Category::create(['name' => 'Technique de nage', 'slug' => 'technique-de-nage', 'status' => 'active']);
        Category::create(['name' => 'Catégorie cachée', 'slug' => 'cachee', 'status' => 'inactive']);
        FichesCategory::create(['name' => 'Éducatifs crawl', 'slug' => 'educatifs-crawl', 'is_active' => true]);
        WorkoutSection::create(['name' => 'Endurance', 'slug' => 'endurance', 'is_active' => true]);
        Cache::forget(PublicMenu::CACHE_KEY);

        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('#<ul class="navbar-nav me-auto ms-lg-4 pm-nav">.*?</ul>\s*\{?#s', $html, $m);
        $nav = substr($html, strpos($html, 'pm-nav'), 30000);

        $this->assertStringContainsString('Technique de nage', $nav);
        $this->assertStringContainsString(route('public.category', 'technique-de-nage'), $nav);
        $this->assertStringNotContainsString('Catégorie cachée', $nav);
        $this->assertStringContainsString('Éducatifs crawl', $nav);
        $this->assertStringContainsString('Endurance', $nav);
    }

    public function test_outils_veille_et_recherche(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Santé &amp; composition corporelle', false)
            ->assertSee(route('tools.category.swimming'))
            ->assertSee('Outils en développement')
            ->assertSee('Veille')
            ->assertSee(route('public.catalogue.index'))
            ->assertSee('action="' . route('search') . '"', false);
    }
}
