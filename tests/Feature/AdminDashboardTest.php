<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nouvelle administration (lot 23) : menu de gauche selon le rôle, chiffres clés, accès rapide.
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_le_tableau_de_bord_affiche_les_chiffres_cles_et_les_rubriques(): void
    {
        $admin = $this->userWithRole('admin');
        Payment::create(['user_id' => $admin->id, 'plan_type' => '12_months', 'amount_paid' => 9600, 'stripe_payment_intent_id' => 'pi_test_dash', 'status' => 'completed']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Utilisateurs inscrits')
            ->assertSee('Paiements encaissés')
            ->assertSee('96 €')
            ->assertSee('Paiements du mois')
            ->assertSee('Articles publiés')
            // Rubriques de l'accès rapide
            ->assertSee('Entraînement')
            ->assertSee('Catalogue de formation')
            ->assertSee('Membres et ventes')
            // L'ancienne cloche de notifications factice a disparu
            ->assertDontSee('Il y a 5 minutes');
    }

    public function test_le_menu_d_un_admin_contient_toutes_les_rubriques(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Liste des articles')
            ->assertSee('Utilisateurs')
            ->assertSee('Paiements')
            ->assertSee('Médiathèque')
            ->assertSee('aria-current="page"', false);
    }

        public function test_le_menu_d_un_editeur_ne_montre_que_ses_rubriques(): void
    {
        $html = $this->actingAs($this->userWithRole('editor'))
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->getContent();

        // On ne vérifie que le menu de gauche (<aside>), pas le contenu de la page
        $menu = substr($html, strpos($html, '<aside'), strpos($html, '</aside>') - strpos($html, '<aside'));

        $this->assertStringContainsString('Liste des articles', $menu);
        $this->assertStringContainsString('Liste des séances', $menu);
        $this->assertStringContainsString('Liste des vidéos', $menu);

        foreach (['admin.users.index', 'admin.payments.index', 'admin.media.index', 'admin.categories.index'] as $route) {
            $this->assertStringNotContainsString(route($route), $menu);
        }
    }
}
