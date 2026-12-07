<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Administration → « Aperçu des espaces » (lot 24).
 */
class AreaPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_l_admin_voit_les_trois_espaces(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.area-preview'))
            ->assertOk()
            ->assertSee('Aperçu des espaces')
            ->assertSee('Site public')
            ->assertSee('Espace membre')
            ->assertSee('Espace éditeur')
            ->assertSee('href="' . route('home') . '" target="_blank"', false)
            ->assertSee('href="' . route('user.dashboard') . '" target="_blank"', false)
            ->assertSee('href="' . route('admin.posts.index') . '" target="_blank"', false);
    }

    public function test_l_entree_est_dans_le_menu_de_l_admin(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.dashboard'))
            ->assertSee(route('admin.area-preview'), false);
    }

    public function test_un_editeur_ou_un_membre_n_y_a_pas_acces(): void
    {
        $this->actingAs($this->userWithRole('editor'))->get(route('admin.area-preview'))->assertForbidden();
        $this->actingAs($this->userWithRole('user'))->get(route('admin.area-preview'))->assertForbidden();
    }
}
