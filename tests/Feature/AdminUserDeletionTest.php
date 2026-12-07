<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Suppression d'un utilisateur par l'admin (lot 38) : le compte est réellement effacé,
 * paiements et médias sont conservés, détachés du compte.
 */
class AdminUserDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_supprimer_un_membre_efface_le_compte_et_conserve_ses_paiements(): void
    {
        $admin = $this->userWithRole('admin');
        $membre = $this->userWithRole('user');
        $paiement = Payment::create(['user_id' => $membre->id, 'plan_type' => '6_months', 'amount_paid' => 6600, 'stripe_payment_intent_id' => 'pi_test_admin', 'status' => 'completed']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $membre))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertNull(User::withTrashed()->find($membre->id));
        $this->assertNotNull($paiement->fresh());
        $this->assertNull($paiement->fresh()->user_id);
    }

    public function test_supprimer_un_editeur_conserve_ses_medias(): void
    {
        $admin = $this->userWithRole('admin');
        $editeur = $this->userWithRole('editor');

        // Le modèle Media enregistre l'utilisateur connecté comme auteur de l'envoi
        $this->actingAs($editeur);
        $media = Media::create([
            'name' => 'Bassin', 'file_name' => 'bassin.jpg', 'original_name' => 'bassin.jpg',
            'mime_type' => 'image/jpeg', 'path' => 'media/bassin.jpg', 'size' => 1000,
        ]);
        $this->assertSame($editeur->id, (int) $media->uploaded_by);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $editeur));

        $this->assertNotNull(Media::find($media->id));
        $this->assertNull(Media::find($media->id)->uploaded_by);
        $this->assertNull(User::withTrashed()->find($editeur->id));
    }

    public function test_un_admin_ne_peut_pas_supprimer_son_propre_compte(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertNotNull($admin->fresh());
    }

    public function test_un_non_admin_ne_peut_pas_supprimer_un_utilisateur(): void
    {
        $cible = $this->userWithRole('user');

        $this->actingAs($this->userWithRole('editor'))
            ->delete(route('admin.users.destroy', $cible))
            ->assertForbidden();

        $this->assertNotNull($cible->fresh());
    }

    public function test_un_paiement_sans_compte_s_affiche_dans_l_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $membre = $this->userWithRole('user');
        Payment::create(['user_id' => $membre->id, 'plan_type' => '3_months', 'amount_paid' => 4500, 'stripe_payment_intent_id' => 'pi_test_orphelin', 'status' => 'completed']);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $membre));

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk()->assertSee('Compte supprimé');
    }
}
