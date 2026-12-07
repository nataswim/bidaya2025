<?php

namespace Tests\Feature;

use App\Support\PublicMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages d'outils : nouvel outil « Départs avec bip », fine barre à la place du menu du haut,
 * page /outils sans vidéo avec les catégories en couleurs.
 */
class ToolsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_outil_departs_avec_bip_s_affiche_sans_le_menu_du_haut(): void
    {
        $this->get('/outils/departs-bip')
            ->assertOk()
            ->assertSee('Départs avec bip')
            ->assertSee('Lancer la série')
            ->assertSee('class="tl-bar"', false)
            ->assertSee('Tous les outils')
            ->assertSee(route('tools.index'), false)
            ->assertDontSee('id="navbarNav"', false);
    }

    public function test_les_autres_outils_n_ont_plus_le_menu_du_haut(): void
    {
        foreach (['tools.bmi', 'tools.chronometre', 'tools.vnc', 'tools.chronometre-pro', 'tools.swimming-efficiency'] as $name) {
            $this->get(route($name))
                ->assertOk()
                ->assertSee('class="tl-bar"', false)
                ->assertDontSee('id="navbarNav"', false);
        }
    }

    public function test_la_page_outils_garde_le_menu_et_liste_les_categories_en_couleurs(): void
    {
        $response = $this->get(route('tools.index'))
            ->assertOk()
            ->assertSee('id="navbarNav"', false)
            ->assertDontSee('class="tl-bar"', false)
            ->assertDontSee('<video', false)
            ->assertSee(route('tools.departs-bip'), false);

        foreach (PublicMenu::TOOL_CATEGORIES as [$label, $routeName]) {
            $response->assertSee(route($routeName), false);
        }
        $this->assertSame(count(PublicMenu::TOOL_CATEGORIES), substr_count($response->getContent(), 'class="tl-cat"'));
    }

    public function test_les_pages_categories_gardent_le_menu_et_la_natation_propose_le_nouvel_outil(): void
    {
        $this->get(route('tools.category.swimming'))
            ->assertOk()
            ->assertSee('id="navbarNav"', false)
            ->assertSee(route('tools.departs-bip'), false);
    }
}
