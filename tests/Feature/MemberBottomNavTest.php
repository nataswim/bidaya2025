<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Barre de navigation du bas sur téléphone (lot 30).
 */
class MemberBottomNavTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /** Partie <nav class="mbn"> de la page */
    private function bottomNav(string $html): string
    {
        preg_match('#<nav class="mbn.*?</nav>#s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_un_premium_a_accueil_planifier_progres_compte(): void
    {
        $nav = $this->bottomNav($this->actingAs($this->userWithRole('user'))
            ->get(route('user.dashboard'))->assertOk()->getContent());

        foreach (['Accueil', 'Planifier', 'Progrès', 'Compte'] as $label) {
            $this->assertStringContainsString($label, $nav);
        }
        $this->assertStringContainsString('aria-current="page"', $nav);
    }

    public function test_un_visiteur_a_carnets_et_premium(): void
    {
        $nav = $this->bottomNav($this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.dashboard'))->assertOk()->getContent());

        $this->assertStringNotContainsString('Carnets', $nav);
        $this->assertStringContainsString('Messages', $nav);
        $this->assertStringContainsString(route('payments.index'), $nav);
        $this->assertStringNotContainsString('Progrès', $nav);
    }
}
