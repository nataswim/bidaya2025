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
            'bio' => 'Nageur loisir',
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
        $response->assertRedirect(route('dashboard', absolute: false));

        // Le nouveau compte reçoit le rôle visiteur
        $this->assertSame('visitor', User::where('email', 'test@example.com')->first()->role->slug);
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
}
