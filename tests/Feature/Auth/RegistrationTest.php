<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Inscription Nataswim : formulaire en 3 étapes, rôle « visitor » attribué automatiquement.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(
            ['slug' => 'visitor'],
            ['name' => 'visitor', 'display_name' => 'Visiteur', 'is_default' => true]
        );
    }

    /**
     * Données valides du formulaire d'inscription
     */
    private function donneesInscription(array $remplacements = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'username' => 'nageur_test',
            'first_name' => 'Test',
            'last_name' => 'User',
            'date_of_birth' => '1990-05-12',
            'phone' => '0612345678',
            'country' => 'FR',
            'city' => 'Lyon',
            'bio' => 'Nageur / Nageuse',
            'plan' => '6_months',
        ], $remplacements);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->donneesInscription());

        $this->assertAuthenticated();
        // Étape suivante : la page Tarifs avec la formule choisie
        $response->assertRedirect(route('payments.index', ['plan' => '6_months']));

        // Le nouveau compte reçoit le rôle visiteur
        $user = User::where('email', 'test@example.com')->first();
        $this->assertSame('visitor', $user->role->slug);

        // Pays et ville enregistrés
        $this->assertSame('FR', $user->country);
        $this->assertSame('Lyon', $user->city);
        $this->assertSame('Lyon, France', $user->location);
    }

    public function test_registration_requires_country_and_city(): void
    {
        $this->post('/register', $this->donneesInscription(['country' => '', 'city' => '']))
            ->assertSessionHasErrors(['country', 'city']);
        $this->assertGuest();

        // Pays inconnu refusé
        $this->post('/register', $this->donneesInscription(['country' => 'ZZ']))
            ->assertSessionHasErrors('country');
        $this->assertGuest();
    }

    public function test_the_form_shows_country_and_city_with_france_selected(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="country"', false)
            ->assertSee('name="city"', false)
            ->assertSee('<option value="FR" selected>France</option>', false);
    }

    public function test_registration_requires_the_personal_information(): void
    {
        $response = $this->post('/register', $this->donneesInscription([
            'username' => '',
            'phone' => '',
        ]));

        $response->assertSessionHasErrors(['username', 'phone']);
        $this->assertGuest();
    }

    public function test_registration_is_refused_for_minors(): void
    {
        $response = $this->post('/register', $this->donneesInscription([
            'date_of_birth' => now()->subYears(15)->format('Y-m-d'),
        ]));

        $response->assertSessionHasErrors('date_of_birth');
        $this->assertGuest();
    }

    public function test_registration_requires_a_plan(): void
    {
        $response = $this->post('/register', $this->donneesInscription(['plan' => '']));

        $response->assertSessionHasErrors('plan');
        $this->assertGuest();
    }

    public function test_registration_refuses_an_unknown_plan(): void
    {
        $response = $this->post('/register', $this->donneesInscription(['plan' => '24_months']));

        $response->assertSessionHasErrors('plan');
        $this->assertGuest();
    }

    public function test_registration_form_shows_the_profiles_and_the_plans(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Entraîneur / Coach')
            ->assertSee('Enseignant / Professeur')
            ->assertSee('Triathlète')
            ->assertSee('Nageur / Nageuse')
            ->assertSee('Autre (à préciser)')
            ->assertDontSee('Chercheur / Consultant')
            ->assertSee('name="plan"', false);
    }

    public function test_the_pricing_page_highlights_the_chosen_plan(): void
    {
        $this->post('/register', $this->donneesInscription(['plan' => '12_months']));

        $this->get(route('payments.index', ['plan' => '12_months']))
            ->assertOk()
            ->assertSee('Vous avez choisi la formule')
            ->assertSee('12 mois');
    }
}
