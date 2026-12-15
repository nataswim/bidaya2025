<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Palette Nataswim (lot 74) : variables chargées sur le site public, thème Bootstrap redirigé sauf sur les pages Outils
 */
class PublicPaletteTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_palette_et_le_theme_sont_charges_sur_le_site_public(): void
    {
        $html = $this->get(route('guide'))->assertOk()->getContent();

        $this->assertStringContainsString('/css/palette.css?v=', $html);
        $this->assertStringContainsString('/css/theme-public.css?v=', $html);
        // Après le thème compilé (Vite), avant les styles des pages
        $this->assertLessThan(strpos($html, '/css/footer.css'), strpos($html, '/css/theme-public.css'));
        $this->assertStringContainsString('<meta name="theme-color" content="#347883">', $html);
    }

    public function test_les_pages_outils_gardent_leur_noir_et_jaune(): void
    {
        $html = $this->get(route('tools.index'))->assertOk()->getContent();

        $this->assertStringContainsString('/css/palette.css?v=', $html); // variables seulement
        $this->assertStringNotContainsString('/css/theme-public.css', $html);
    }

    public function test_les_cinq_couleurs_de_la_palette_sont_definies(): void
    {
        $css = file_get_contents(public_path('css/palette.css'));

        foreach (['#347883', '#51b7d5', '#4dadc1', '#5fcaca'] as $color) {
            $this->assertStringContainsString($color, $css);
        }
        $this->assertStringContainsString('#4dacc0', $css); // fusionnée avec #4dadc1 (écart invisible)
        $this->assertStringContainsString('"theme_color": "#347883"', file_get_contents(public_path('manifest.webmanifest')));
    }

    public function test_plus_de_boutons_jaune_et_vert_dans_l_en_tete(): void
    {
        $header = file_get_contents(resource_path('views/layouts/partials/public-header.blade.php'));

        $this->assertStringNotContainsString('#ffc107', $header);
        $this->assertStringNotContainsString('#198754', $header);
        $this->assertStringContainsString('.pm-btn--green { background: var(--ns-profond); color: #fff; }', $header);
    }
}
