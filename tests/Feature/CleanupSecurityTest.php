<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 34 : liens réservés aux admins masqués aux éditeurs, ancienne page /user, limitation des tentatives.
 */
class CleanupSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_un_editeur_ne_voit_plus_les_liens_vers_les_categories(): void
    {
        $editeur = $this->userWithRole('editor');

        $this->actingAs($editeur)->get(route('admin.posts.index'))
            ->assertOk()
            ->assertDontSee('Gerer les categories');

        $this->actingAs($editeur)->get(route('admin.fiches.index'))
            ->assertOk()
            ->assertDontSee('Gérer les sous-catégories');

        $this->actingAs($this->userWithRole('admin'))->get(route('admin.posts.index'))
            ->assertSee('Gerer les categories');
    }

    public function test_l_ancienne_page_user_redirige_vers_le_tableau_de_bord(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get('/user')
            ->assertRedirect('/user/dashboard');
    }

    public function test_les_demandes_de_mot_de_passe_oublie_sont_limitees(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('password.email'), ['email' => 'inconnu@example.com'])->assertStatus(302);
        }

        $this->post(route('password.email'), ['email' => 'inconnu@example.com'])->assertStatus(429)
            ->assertSee('Trop de tentatives');
    }
}
