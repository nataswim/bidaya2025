<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Notebook;
use App\Models\Role;
use App\Models\User;
use App\Support\MemberProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Espace adapté au profil et liste « Bien démarrer » (lot 29).
 */
class MemberProfileSpaceTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    public function test_le_profil_est_deduit_de_l_inscription(): void
    {
        $this->assertSame(MemberProfile::COACH, MemberProfile::of(new User(['bio' => 'Entraîneur / Coach'])));
        $this->assertSame(MemberProfile::COACH, MemberProfile::of(new User(['bio' => 'Nageur / Nageuse | Enseignant / Professeur'])));
        $this->assertSame(MemberProfile::SPORTIF, MemberProfile::of(new User(['bio' => 'Nageur / Nageuse | Triathlète'])));
        $this->assertSame(MemberProfile::SPORTIF, MemberProfile::of(new User(['bio' => null])));
    }

    public function test_un_entraineur_voit_les_ressources_en_premier(): void
    {
        $html = $this->actingAs($this->userWithRole('user', ['bio' => 'Entraîneur / Coach']))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Espace entraîneur')
            ->assertSee('Fiches techniques')
            ->assertSee('Documents &amp; eBooks', false)
            ->getContent();

        // Les accès rapides passent avant « Ma semaine »
        $this->assertLessThan(strpos($html, 'id="mbr-week"'), strpos($html, 'id="mbr-tiles"'));
    }

    public function test_un_sportif_voit_sa_semaine_puis_planifier_et_progres(): void
    {
        $html = $this->actingAs($this->userWithRole('user', ['bio' => 'Nageur / Nageuse']))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Espace sportif')
            ->assertSee(route('user.progress'))
            ->getContent();

        $this->assertLessThan(strpos($html, 'id="mbr-tiles"'), strpos($html, 'id="mbr-week"'));
    }

    public function test_un_visiteur_sportif_est_dirige_vers_les_tarifs_pour_les_fonctions_premium(): void
    {
        $this->actingAs($this->userWithRole('visitor', ['bio' => 'Triathlète']))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertDontSee(route('user.progress'))
            ->assertSee('Premium');
    }

    public function test_bien_demarrer_se_coche_tout_seul_puis_disparait(): void
    {
        $user = $this->userWithRole('visitor', ['first_name' => null, 'last_name' => null]);

        $this->actingAs($user)->get(route('user.dashboard'))
            ->assertSee('Bien démarrer')
            ->assertSee('0 / 2 étapes');

        $user->update(['first_name' => 'Léa', 'last_name' => 'Martin']);
        // Visiteur : l'étape suivante mène aux formules (les carnets sont réservés au Premium)
        $this->actingAs($user->fresh())->get(route('user.dashboard'))
            ->assertSee('1 / 2 étapes')
            ->assertSee('Activer mon accès Premium');
    }

    public function test_bien_demarrer_disparait_quand_un_premium_a_tout_fait(): void
    {
        $user = $this->userWithRole('user', ['first_name' => 'Léa', 'last_name' => 'Martin']);
        Notebook::create(['user_id' => $user->id, 'title' => 'Mon carnet', 'content_type' => 'posts']);
        Event::create(['user_id' => $user->id, 'title' => 'Footing', 'type' => 'entrainement', 'color' => '#0173b4',
            'event_date' => now()->toDateString(), 'event_time' => '07:00', 'status' => 'completed']);
        \App\Models\UserPlan::forceCreate(['user_id' => $user->id, 'plan_id' => \App\Models\Plan::forceCreate(['titre' => 'Plan test'])->id]);

        $this->actingAs($user)->get(route('user.dashboard'))->assertDontSee('Bien démarrer');
    }

    public function test_un_visiteur_ne_voit_pas_les_carnets_reserves_au_premium(): void
    {
        $html = $this->actingAs($this->userWithRole('visitor'))->get(route('user.dashboard'))->assertOk()->getContent();

        preg_match('#<aside.*?</aside>#s', $html, $menu);
        $this->assertStringNotContainsString(route('user.notebooks.index'), $menu[0]);
        $this->assertStringNotContainsString('href="' . route('user.notebooks.index') . '"', $html);
    }

    public function test_un_premium_a_les_etapes_de_planification(): void
    {
        $user = $this->userWithRole('user', ['first_name' => 'Léa', 'last_name' => 'Martin']);
        Event::create(['user_id' => $user->id, 'title' => 'Footing', 'type' => 'entrainement', 'color' => '#0173b4',
            'event_date' => now()->toDateString(), 'event_time' => '07:00', 'status' => 'completed']);

        $this->actingAs($user)->get(route('user.dashboard'))
            ->assertSee('3 / 5 étapes')
            ->assertSee('Découvrir un plan d&#039;entraînement', false);
    }
}
