<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Espace membre (lot 26) : cadre de l'administration avec menu à gauche selon le rôle,
 * lien texte « Comment utiliser l'application » à la place de l'image du guide.
 */
class MemberAreaLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /** Partie <aside> (menu de gauche) de la page */
    private function sidebar(string $html): string
    {
        preg_match('#<aside.*?</aside>#s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_un_visiteur_voit_le_menu_membre_sans_la_planification(): void
    {
        $html = $this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Espace membre')
            ->getContent();

        $menu = $this->sidebar($html);
        $this->assertStringNotContainsString('Carnets', $menu); // réservés au Premium
        $this->assertStringContainsString('Mon profil', $menu);
        $this->assertStringContainsString('Passer Premium', $menu);
        $this->assertStringContainsString('Contenus du site', $menu);
        $this->assertStringNotContainsString('Planification', $menu);
        $this->assertStringContainsString('aria-current="page"', $menu);
    }

    public function test_un_premium_voit_la_planification_et_pas_passer_premium(): void
    {
        $menu = $this->sidebar($this->actingAs($this->userWithRole('user'))
            ->get(route('user.notebooks.index'))
            ->assertOk()
            ->getContent());

        $this->assertStringContainsString('Planification', $menu);
        $this->assertStringNotContainsString('Passer Premium', $menu);
    }

    public function test_le_lien_administration_n_apparait_que_pour_un_admin(): void
    {
        $this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.dashboard'))
            ->assertDontSee(route('admin.dashboard'));

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('user.dashboard'))
            ->assertSee(route('admin.dashboard'));
    }

    public function test_le_lien_texte_du_guide_remplace_l_image(): void
    {
        $this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.dashboard'))
            ->assertSee("Comment utiliser l'application", false)
            ->assertDontSee('mode-emploi-nataswim.jpg');

        foreach (['features', 'guidecarnet', 'guideplanif'] as $page) {
            $this->get(route($page))
                ->assertOk()
                ->assertSee("Comment utiliser l'application", false)
                ->assertDontSee('mode-emploi-nataswim.jpg');
        }
    }
}
