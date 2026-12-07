<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 37 : pays et ville dans le profil du membre et dans l'administration.
 */
class MemberLocationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    public function test_le_membre_modifie_son_pays_et_sa_ville(): void
    {
        $user = $this->userWithRole('visitor');

        $this->actingAs($user)->get(route('user.profile.edit'))->assertOk()->assertSee('name="city"', false);

        $this->actingAs($user)->put(route('user.profile.update'), [
            'name' => $user->name, 'email' => $user->email, 'locale' => 'fr', 'timezone' => 'Europe/Paris',
            'country' => 'BE', 'city' => 'Liège',
        ])->assertRedirect(route('user.profile.edit'));

        $this->assertSame('Liège, Belgique', $user->fresh()->location);
    }

    public function test_l_admin_voit_la_ville_et_le_pays(): void
    {
        $admin = $this->userWithRole('admin');
        $membre = $this->userWithRole('user', ['country' => 'CH', 'city' => 'Genève']);

        // Colonne Pays (avec la ville en dessous)
        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee('Suisse')->assertSee('Genève');
        $this->actingAs($admin)->get(route('admin.users.show', $membre))->assertSee('Genève, Suisse');
    }

    public function test_la_suppression_du_compte_efface_pays_et_ville(): void
    {
        $membre = $this->userWithRole('visitor', ['country' => 'FR', 'city' => 'Lyon']);

        app(AccountDeletionService::class)->delete($membre);

        // Le compte (et donc pays et ville) n'existe plus
        $this->assertNull(User::withTrashed()->find($membre->id));
    }
}
