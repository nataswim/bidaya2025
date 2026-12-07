<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 35 : l'application s'ouvre sur l'accueil du site, barre du bas sur téléphone dans le site public.
 */
class PublicBottomNavTest extends TestCase
{
    use RefreshDatabase;

    /** Partie <nav class="mbn"> de la page */
    private function bottomNav(string $html): string
    {
        preg_match('#<nav class="mbn.*?</nav>#s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_l_application_demarre_sur_l_accueil_du_site(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('/', parse_url($manifest['start_url'], PHP_URL_PATH));
    }

    public function test_un_visiteur_non_connecte_a_la_barre_avec_connexion(): void
    {
        $nav = $this->bottomNav($this->get(route('home'))->assertOk()->getContent());

        foreach (['Accueil', 'Articles', 'Séances', 'Outils', 'Connexion'] as $label) {
            $this->assertStringContainsString($label, $nav);
        }
        $this->assertStringContainsString(route('login'), $nav);
        $this->assertStringContainsString('aria-current="page"', $nav);
    }

    public function test_un_membre_connecte_a_le_lien_mon_espace(): void
    {
        $role = Role::firstOrCreate(['slug' => 'visitor'], ['name' => 'visitor', 'display_name' => 'Visiteur']);

        $nav = $this->bottomNav($this->actingAs(User::factory()->create(['role_id' => $role->id]))
            ->get(route('tools.index'))->assertOk()->getContent());

        $this->assertStringContainsString('Mon espace', $nav);
        $this->assertStringContainsString(route('user.dashboard'), $nav);
        $this->assertStringNotContainsString('Connexion', $nav);
    }
}
