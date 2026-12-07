<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Administration → Utilisateurs (lot 25) : profil d'inscription, dernières connexions,
 * suppression multiple et filtre par rôle.
 */
class AdminUsersListTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    public function test_une_connexion_enregistre_la_date_l_ip_et_le_compteur(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-123']);

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('127.0.0.1', $user->last_login_ip);
        $this->assertSame(1, (int) $user->login_count);
    }

    public function test_la_liste_affiche_le_profil_d_inscription_et_plus_le_code_brut(): void
    {
        $admin = $this->userWithRole('admin');
        $this->userWithRole('visitor', ['bio' => 'Nageur / Nageuse | Triathlète', 'username' => 'pseudo']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Nageur / Nageuse, Triathlète')
            ->assertDontSee('{{ $user->username }}', false);
    }

    public function test_les_cinq_dernieres_connexions_sont_affichees(): void
    {
        $admin = $this->userWithRole('admin');
        $this->userWithRole('visitor', ['name' => 'Membre Recent', 'last_login_at' => now()->subMinutes(5)]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Dernières connexions')
            ->assertSee('Membre Recent');
    }

    public function test_suppression_multiple_anonymise_la_selection_sauf_son_propre_compte(): void
    {
        $admin = $this->userWithRole('admin');
        $a = $this->userWithRole('visitor');
        $b = $this->userWithRole('visitor');
        $garde = $this->userWithRole('visitor');

        $this->actingAs($admin)
            ->post(route('admin.users.bulk-destroy'), ['user_ids' => [$a->id, $b->id, $admin->id]])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', fn ($msg) => str_starts_with($msg, '2 utilisateur(s)'));

        $this->assertSame('deleted', $a->fresh()->status);
        $this->assertSame('deleted', $b->fresh()->status);
        $this->assertNotSame('deleted', $admin->fresh()->status);
        $this->assertNotSame('deleted', $garde->fresh()->status);
    }

    public function test_un_non_admin_ne_peut_pas_supprimer_en_masse(): void
    {
        $editeur = $this->userWithRole('editor');
        $cible = $this->userWithRole('visitor');

        $this->actingAs($editeur)
            ->post(route('admin.users.bulk-destroy'), ['user_ids' => [$cible->id]])
            ->assertForbidden();

        $this->assertNotSame('deleted', $cible->fresh()->status);
    }

    public function test_le_filtre_par_role_fonctionne(): void
    {
        $admin = $this->userWithRole('admin', ['name' => 'Admin Principal']);
        $this->userWithRole('editor', ['name' => 'Editeur Filtre']);
        $visitor = $this->userWithRole('visitor', ['name' => 'Visiteur Filtre']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => $visitor->role_id]))
            ->assertOk()
            ->assertSee('Visiteur Filtre')
            ->assertDontSee('Editeur Filtre');
    }
}
