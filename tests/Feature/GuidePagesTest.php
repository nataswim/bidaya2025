<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 39 : guide d'utilisation refait (sans image d'en-tête) et page « L'application », reliés par des onglets.
 */
class GuidePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_guide_est_refait_sans_image_d_en_tete(): void
    {
        $html = $this->get(route('guide'))->assertOk()
            ->assertSee('Guide d&#039;utilisation', false)
            ->assertSee('Par où commencer ?')
            ->assertSee('Une séance type en 4 étapes')
            ->assertSee('Questions fréquentes')
            ->assertDontSee('mode-emploi-nataswim.jpg')
            ->assertDontSee('5€/mois')
            ->getContent();

        // En-tête sans image
        preg_match('#<header class="gd-hero">.*?</header>#s', $html, $hero);
        $this->assertStringNotContainsString('<img', $hero[0]);

        // Prix réels des formules
        $this->assertStringContainsString('45 €', $html);
        $this->assertStringContainsString('96 €', $html);
    }

    public function test_la_page_application_explique_l_installation_et_l_utilisation(): void
    {
        $this->get(route('application'))->assertOk()
            ->assertSee('L&#039;application Nataswim', false)
            ->assertSee('Android')
            ->assertSee('iPhone / iPad')
            ->assertSee('Activer les notifications')
            ->assertSee('Utiliser l&#039;application', false);
    }

    public function test_les_deux_pages_sont_reliees(): void
    {
        $this->get(route('guide'))->assertSee('href="' . route('application') . '"', false);
        $this->get(route('application'))->assertSee('href="' . route('guide') . '"', false);
        $this->get(route('home'))->assertSee(route('application'));
    }
}
