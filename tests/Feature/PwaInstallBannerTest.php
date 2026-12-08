<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bandeau « Installer l'application » : présent (caché au départ) sur le site public,
 * y compris les pages d'outils ; le script décide de l'afficher.
 */
class PwaInstallBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_bandeau_est_present_et_cache_au_chargement_sur_le_site(): void
    {
        foreach (['home', 'public.index', 'tools.index', 'tools.departs-bip'] as $name) {
            $this->get(route($name))->assertOk()
                ->assertSee('id="pwaBanner"', false)
                ->assertSee('aria-label="Installer l\'application Nataswim" hidden', false)
                ->assertSee('js/pwa-install.js', false)
                ->assertSee('data-pwa="install"', false)
                ->assertSee('data-pwa="later"', false)
                ->assertSee('Sur l\'écran d\'accueil', false);
        }
    }

    public function test_le_script_respecte_les_regles_d_affichage(): void
    {
        $js = file_get_contents(public_path('js/pwa-install.js'));

        $this->assertStringContainsString('var DELAY_MS = 30 * 1000;', $js);           // 30 secondes
        $this->assertStringContainsString('var LATER_MS = 24 * 60 * 60 * 1000;', $js); // « Plus tard » : 1 jour
        $this->assertStringContainsString("(display-mode: standalone)", $js);           // jamais si installée
        $this->assertStringContainsString('window.navigator.standalone', $js);         // iPhone ouvert depuis l'icône
        $this->assertStringContainsString("'appinstalled'", $js);
    }
}
