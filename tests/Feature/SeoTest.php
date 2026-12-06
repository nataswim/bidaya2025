<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie les balises SEO du layout public (lot 10).
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_site_est_declare_en_francais(): void
    {
        $this->get('/')->assertOk()->assertSee('<html lang="fr">', false);
    }

    public function test_le_titre_de_partage_reprend_le_titre_de_la_page(): void
    {
        $titre = 'Contactez-nous - ' . config('app.name');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="' . $titre . '">', false)
            ->assertSee('<meta name="twitter:title" content="' . $titre . '">', false);
    }

    public function test_les_donnees_structurees_du_site_sont_presentes(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"Organization"', false);
    }

    public function test_la_recherche_n_est_pas_indexee(): void
    {
        $this->get(route('search'))->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);

        // Les autres pages restent indexables
        $this->get('/')->assertDontSee('name="robots"', false);
    }

    public function test_une_image_relative_devient_une_adresse_complete(): void
    {
        $vue = $this->blade(
            "@extends('layouts.public')\n"
            . "@section('title', 'Test image')\n"
            . "@section('og_image', '/storage/media/test.jpg')\n"
            . "@section('content') contenu @endsection"
        );

        $vue->assertSee('<meta property="og:image" content="' . url('/storage/media/test.jpg') . '">', false);
    }
}
