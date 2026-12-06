<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie le contrôle d'accès à l'administration (lot 1 sécurité).
 * Base utilisée : bidaya2025_testing (voir phpunit.xml), jamais la base de travail.
 */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur avec le rôle demandé (admin, editor, user).
     */
    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => ucfirst($slug), 'display_name' => ucfirst($slug)]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    // ---------- Tableau de bord /admin ----------

    public function test_un_visiteur_non_connecte_est_redirige_vers_la_connexion(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_un_utilisateur_simple_est_redirige_vers_son_tableau_de_bord(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_un_editeur_est_redirige_vers_son_tableau_de_bord(): void
    {
        $this->actingAs($this->userWithRole('editor'))
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_un_admin_accede_au_tableau_de_bord(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    // ---------- Sitemap ----------

    public function test_un_utilisateur_simple_ne_peut_pas_acceder_au_sitemap(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get(route('admin.sitemap.index'))
            ->assertForbidden();
    }

    public function test_un_utilisateur_simple_ne_peut_pas_vider_le_sitemap(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->post(route('admin.sitemap.clean'))
            ->assertForbidden();
    }

    public function test_un_admin_accede_au_sitemap(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.sitemap.index'))
            ->assertOk();
    }

    // ---------- Gestion des utilisateurs ----------

    public function test_un_utilisateur_simple_ne_peut_pas_lister_les_utilisateurs(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    // ---------- API des sous-catégories ----------

    public function test_un_utilisateur_simple_ne_peut_pas_appeler_l_api_sous_categories_exercices(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->getJson(route('admin.exercice-sous-categories.api.by-category'))
            ->assertForbidden();
    }

    public function test_un_utilisateur_simple_ne_peut_pas_appeler_l_api_sous_categories_fiches(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->getJson(route('admin.fiches-sous-categories.api.by-category'))
            ->assertForbidden();
    }

    public function test_un_editeur_peut_appeler_l_api_sous_categories_fiches(): void
    {
        $this->actingAs($this->userWithRole('editor'))
            ->getJson(route('admin.fiches-sous-categories.api.by-category'))
            ->assertOk()
            ->assertExactJson([]);
    }

    // ---------- Confirmation de paiement ----------

    public function test_un_utilisateur_ne_peut_pas_confirmer_le_paiement_d_un_autre(): void
    {
        $proprietaire = $this->userWithRole('user');
        $autre = $this->userWithRole('user');

        $payment = Payment::create([
            'user_id' => $proprietaire->id,
            'plan_type' => '3_months',
            'amount_paid' => 4500,
            'stripe_payment_intent_id' => 'pi_test_autre_utilisateur',
            'status' => 'pending',
        ]);

        $this->actingAs($autre)
            ->get(route('payments.confirm', ['payment_intent' => $payment->stripe_payment_intent_id]))
            ->assertRedirect(route('payments.index'));

        // Le statut ne doit pas avoir changé
        $this->assertSame('pending', $payment->fresh()->status);
    }
}
