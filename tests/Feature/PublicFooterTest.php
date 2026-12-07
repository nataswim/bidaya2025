<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 41 : la section avant le pied de page (contact + compteur « En Ligne ») est retirée de tout le site.
 */
class PublicFooterTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_section_avant_le_pied_de_page_n_existe_plus(): void
    {
        foreach (['home', 'guide', 'application', 'contact'] as $page) {
            $this->get(route($page))
                ->assertOk()
                ->assertDontSee('Nous sommes là pour répondre à vos questions.')
                ->assertDontSee('En Ligne : - Visiteurs')
                ->assertDontSee('nataswimshop.com/boutique', false)
                // le reste du pied de page est conservé
                ->assertSee('Mentions', false);
        }
    }
}
