<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 38 : statistiques des utilisateurs, nom + recherche Google, colonne Pays, purge des anciens comptes supprimés.
 */
class UserStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    public function test_la_page_de_statistiques(): void
    {
        $admin = $this->userWithRole('admin', ['created_at' => now()->subYears(2), 'date_of_birth' => null, 'country' => null]);
        $this->userWithRole('user', ['first_name' => 'Léa', 'last_name' => 'Martin', 'created_at' => now(), 'date_of_birth' => now()->subYears(25), 'country' => 'FR']);
        $this->userWithRole('user', ['created_at' => now()->subDays(40), 'date_of_birth' => now()->subYears(34), 'country' => 'FR']);
        $this->userWithRole('visitor', ['created_at' => now()->subDays(40), 'date_of_birth' => now()->subYears(72), 'country' => 'BE',
            'first_name' => 'Paul', 'last_name' => 'Durand', 'last_login_at' => now()->subHour()]);

        $response = $this->actingAs($admin)->get(route('admin.users.statistics'))->assertOk();

        $data = $response->viewData('registrations');
        $this->assertSame(4, $data['total']);
        $this->assertGreaterThanOrEqual(1, $data['week']);

        $ages = collect($response->viewData('ages'))->pluck('count', 'label');
        $this->assertSame(1, $ages['20 à 29 ans']);
        $this->assertSame(1, $ages['30 à 39 ans']);
        $this->assertSame(1, $ages['70 ans et plus']);
        $this->assertSame(1, $ages['Non renseigné']);

        $countries = collect($response->viewData('countries'))->pluck('count', 'name');
        $this->assertSame(2, $countries['France']);
        $this->assertSame(1, $countries['Belgique']);
        $this->assertSame(1, $countries['Non renseigné']);

        $response->assertSee('Les 5 derniers inscrits')->assertSee('Léa Martin')
            ->assertSee('Les 5 dernières connexions')->assertSee('Paul Durand');
    }

    public function test_seul_l_admin_voit_les_statistiques(): void
    {
        $this->actingAs($this->userWithRole('editor'))->get(route('admin.users.statistics'))->assertForbidden();
    }

    public function test_la_liste_affiche_prenom_nom_recherche_google_et_pays(): void
    {
        $admin = $this->userWithRole('admin');
        $this->userWithRole('user', ['name' => 'lea75', 'first_name' => 'Léa', 'last_name' => 'Martin', 'country' => 'CH', 'city' => 'Genève']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Léa Martin')
            ->assertSee('https://www.google.com/search?q=' . urlencode('Léa Martin'), false)
            ->assertSee('<th class="border-0 py-3">Pays</th>', false)
            ->assertSee('Suisse')
            ->assertSee(route('admin.users.statistics'));
    }

    public function test_la_purge_efface_les_anciens_comptes_supprimes_et_garde_les_paiements(): void
    {
        $ancien = $this->userWithRole('user', ['name' => 'Compte supprimé', 'email' => 'supprime-435@nataswim.invalid', 'status' => 'deleted']);
        $corbeille = $this->userWithRole('user');
        $corbeille->delete(); // ancienne suppression « douce »
        $actif = $this->userWithRole('user');
        $paiement = Payment::create(['user_id' => $ancien->id, 'plan_type' => '3_months', 'amount_paid' => 4500, 'stripe_payment_intent_id' => 'pi_purge', 'status' => 'completed']);

        $this->artisan('users:purge-deleted --dry-run')->expectsOutputToContain('2 ancien(s)')->assertSuccessful();
        $this->assertNotNull(User::withTrashed()->find($ancien->id));

        $this->artisan('users:purge-deleted --force')->assertSuccessful();

        $this->assertNull(User::withTrashed()->find($ancien->id));
        $this->assertNull(User::withTrashed()->find($corbeille->id));
        $this->assertNotNull($actif->fresh());
        $this->assertNull($paiement->fresh()->user_id);
    }
}
