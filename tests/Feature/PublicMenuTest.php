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

    public function test_compte_sous_le_menu_et_icones_sur_telephone_pour_un_visiteur(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        // Téléphone : Connexion et Créer un compte à côté du menu ☰
        preg_match('#pm-mobile-account">(.*?)</div>#s', $html, $mobile);
        $this->assertStringContainsString(route('login'), $mobile[1]);
        $this->assertStringContainsString(route('register'), $mobile[1]);

        // Ordinateur : barre sous <nav> avec recherche, Connexion (vert) et Créer un compte (jaune)
        $bar = substr($html, strpos($html, '</nav>'), 4000);
        $this->assertStringContainsString('pm-account-bar', $bar);
        $this->assertStringContainsString('action="' . route('search') . '"', $bar);
        $this->assertMatchesRegularExpression('#pm-btn--green.*Connexion#s', $bar);
        $this->assertMatchesRegularExpression('#pm-btn--yellow.*Créer un compte#s', $bar);
    }

    public function test_chaque_rubrique_a_sa_couleur(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(8, substr_count($html, 'style="--pm-bg:'));
        $this->assertStringContainsString('--pm-bg: #e7f1ff; --pm-fg: #0b5ed7;', $html);
    }

    public function test_un_membre_connecte_a_son_compte_sur_telephone_et_sous_le_menu(): void
    {
        $role = \App\Models\Role::firstOrCreate(['slug' => 'user'], ['name' => 'user', 'display_name' => 'Premium']);
        $user = \App\Models\User::factory()->create(['role_id' => $role->id, 'first_name' => 'Léa']);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Mon espace"', false)
            ->assertSee('Se déconnecter')
            ->assertDontSee('Créer un compte</a>', false);
    }

    public function test_icone_water_pour_les_rubriques_et_dossier_dans_les_sous_menus(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        // Les 8 rubriques ont l'icône « water », et plus aucune des anciennes icônes
        $this->assertSame(8, substr_count($html, '<i class="fas fa-water me-1"'));
        foreach (['fa-newspaper', 'fa-file-lines', 'fa-circle-play', 'fa-person-swimming', 'fa-calculator', 'fa-graduation-cap'] as $old) {
            $this->assertStringNotContainsString('fas '.$old.' me-1', $html);
        }

        // Chaque élément de sous-menu commence par un dossier vide gris clair (8 catégories d'outils au moins)
        $this->assertGreaterThanOrEqual(8, substr_count($html, '<i class="far fa-folder pm-folder"'));
        $this->assertStringContainsString('<i class="far fa-folder pm-folder" aria-hidden="true"></i>Santé &amp; composition corporelle', $html);

        // Texte noir au repos, couleur de la rubrique au survol / page active
        $this->assertStringContainsString('color: #000 !important', $html);
    }
}
