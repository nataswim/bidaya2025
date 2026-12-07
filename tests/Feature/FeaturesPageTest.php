<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 42 : page « Fonctionnalités » refaite.
 */
class FeaturesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_fonctionnalites(): void
    {
        $this->get(route('features'))
            ->assertOk()
            ->assertSee('Des fonctionnalités conçues spécifiquement pour améliorer vos performances')
            ->assertSee("Apprendre, s'entraîner, progresser", false)
            ->assertSee('Comment ça marche ?')
            ->assertSee('Essayez dès maintenant')
            ->assertSee("Ce qu'en disent nos utilisateurs", false)
            ->assertSee('Sophie E.')
            ->assertSee('45 €')
            ->assertSee(route('register'))
            ->assertSee(route('application'))
            ->assertSee(route('guide'));
    }
}
