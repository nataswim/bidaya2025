<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suppression du compte par le membre (RGPD, lot 14).
 */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id, 'phone' => '0612345678']);
    }

    public function test_un_membre_peut_supprimer_son_compte(): void
    {
        $user = $this->userWithRole('user');
        $ancienEmail = $user->email;

        DB::table('notebooks')->insert(['user_id' => $user->id, 'title' => 'Mon carnet', 'content_type' => 'posts', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('events')->insert(['user_id' => $user->id, 'title' => 'Séance', 'event_date' => now()->toDateString(), 'event_time' => '18:00', 'created_at' => now(), 'updated_at' => now()]);
        Payment::create(['user_id' => $user->id, 'plan_type' => '3_months', 'amount_paid' => 4500, 'stripe_payment_intent_id' => 'pi_test_rgpd', 'status' => 'completed']);

        $this->actingAs($user)
            ->delete(route('user.profile.destroy'), ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();

        // Contenus personnels supprimés
        $this->assertSame(0, DB::table('notebooks')->where('user_id', $user->id)->count());
        $this->assertSame(0, DB::table('events')->where('user_id', $user->id)->count());

        // Paiement conservé, compte anonymisé
        $this->assertSame(1, Payment::where('user_id', $user->id)->count());

        $user->refresh();
        $this->assertSame('Compte supprimé', $user->name);
        $this->assertNotSame($ancienEmail, $user->email);
        $this->assertNull($user->phone);
        $this->assertSame('deleted', $user->status);

        // Connexion impossible avec les anciens identifiants
        $this->post('/login', ['email' => $ancienEmail, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_un_mauvais_mot_de_passe_empeche_la_suppression(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->from(route('user.profile.edit'))
            ->delete(route('user.profile.destroy'), ['password' => 'mauvais'])
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect(route('user.profile.edit'));

        $this->assertAuthenticated();
        $this->assertNotSame('deleted', $user->fresh()->status);
    }

    public function test_un_admin_ne_peut_pas_supprimer_son_compte_depuis_l_espace_membre(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->delete(route('user.profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('user.profile.edit'));

        $this->assertAuthenticated();
        $this->assertSame($admin->name, $admin->fresh()->name);
    }

    public function test_le_bouton_est_affiche_aux_membres_mais_pas_aux_admins(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get(route('user.profile.edit'))
            ->assertSee('Supprimer mon compte');

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('user.profile.edit'))
            ->assertDontSee('Supprimer mon compte');
    }
}
