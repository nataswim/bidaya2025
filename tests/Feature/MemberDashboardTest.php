<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tableau de bord membre simplifié (lot 27) : statut, ma semaine, accès rapides, menu enrichi.
 */
class MemberDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    public function test_un_visiteur_voit_l_offre_premium_sans_ma_semaine(): void
    {
        $this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Visiteur')
            ->assertSee('Passer Premium')
            ->assertSee(route('payments.index'))
            ->assertDontSee('Ma semaine')
            // plus de liens Stripe directs (sans identification du membre)
            ->assertDontSee('buy.stripe.com');
    }

    public function test_un_premium_voit_sa_semaine_et_sa_prochaine_activite(): void
    {
        $user = $this->userWithRole('user', ['premium_until' => now()->addMonths(2)]);
        Event::create([
            'user_id' => $user->id, 'title' => 'Séance seuil', 'type' => 'entrainement', 'color' => '#0173b4',
            'event_date' => now()->addDay()->toDateString(), 'event_time' => '18:00', 'status' => 'planned',
        ]);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Membre Premium')
            ->assertSee('Premium jusqu\'au ' . now()->addMonths(2)->format('d/m/Y'), false)
            ->assertSee('Ma semaine')
            ->assertSee('Séance seuil')
            ->assertSee('Enregistrer une séance')
            ->assertDontSee('se termine dans');
    }

    public function test_un_rappel_s_affiche_quand_le_premium_se_termine_bientot(): void
    {
        $this->actingAs($this->userWithRole('user', ['premium_until' => now()->addDays(10)]))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('se termine dans')
            ->assertSee('Renouveler');
    }

    public function test_le_menu_montre_les_plans_et_le_catalogue_selon_le_role(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get(route('user.dashboard'))
            ->assertSee('Mes plans d&#039;entraînement', false)
            ->assertSee('Catalogue de formation');

        $this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.dashboard'))
            ->assertDontSee('Mes plans d&#039;entraînement', false)
            ->assertSee('Catalogue de formation');
    }

    public function test_contenus_du_site_et_bien_demarrer_en_bas(): void
    {
        $html = $this->actingAs($this->userWithRole('visitor', ['first_name' => null]))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Contenus du site')
            ->assertSee('Articles dossiers')
            ->assertSee('Exercices musculation')
            ->assertSee('Outils &amp; calculateurs', false)
            ->assertSee(route('ebook.index'))
            ->getContent();

        // « Bien démarrer » est maintenant placé après les contenus du site
        $this->assertGreaterThan(strpos($html, 'id="mbr-site"'), strpos($html, 'id="mbr-start"'));
        $this->assertGreaterThan(strpos($html, 'id="mbr-tiles"'), strpos($html, 'id="mbr-start"'));
    }
}
