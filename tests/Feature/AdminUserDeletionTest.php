<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Suppression d'un utilisateur par l'admin (lot 20) : anonymisation sans perte des données liées.
 */
class AdminUserDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_supprimer_un_membre_conserve_ses_paiements(): void
    {
        $admin = $this->userWithRole('admin');
        $membre = $this->userWithRole('user');
        Payment::create(['user_id' => $membre->id, 'plan_type' => '6_months', 'amount_paid' => 6600, 'stripe_payment_intent_id' => 'pi_test_admin', 'status' => 'completed']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $membre))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $membre->refresh();
        $this->assertSame('Compte supprimé', $membre->name);
        $this->assertSame('deleted', $membre->status);
        $this->assertNull($membre->role_id);
        $this->assertSame(1, Payment::where('user_id', $membre->id)->count());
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
        $this->assertNull($editeur->fresh()->role_id);
    }

    public function test_un_admin_ne_peut_pas_supprimer_son_propre_compte(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertNotSame('deleted', $admin->fresh()->status);
    }

    public function test_un_non_admin_ne_peut_pas_supprimer_un_utilisateur(): void
    {
        $cible = $this->userWithRole('user');

        $this->actingAs($this->userWithRole('editor'))
            ->delete(route('admin.users.destroy', $cible))
            ->assertForbidden();

        $this->assertNotSame('deleted', $cible->fresh()->status);
    }

    public function test_un_compte_supprime_reste_affichable_dans_l_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $membre = $this->userWithRole('user');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $membre));

        // Le compte anonymisé n'a plus de rôle : les pages de l'admin doivent s'afficher quand même
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.show', $membre))->assertOk();
    }
}
