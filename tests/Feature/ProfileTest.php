<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Profil de l'espace membre : /user/profile/edit (affichage) et PUT /user/profile (mise à jour).
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function membre(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'visitor'],
            ['name' => 'visitor', 'display_name' => 'Visiteur', 'is_default' => true]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs($this->membre())
            ->get(route('user.profile.edit'))
            ->assertOk();
    }

    public function test_guests_cannot_access_the_profile(): void
    {
        $this->get(route('user.profile.edit'))->assertRedirect(route('login'));
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = $this->membre();

        $this->actingAs($user)
            ->put(route('user.profile.update'), [
                'name' => 'Nouveau Nom',
                'email' => 'nouveau@example.com',
                'locale' => 'fr',
                'timezone' => 'Europe/Paris',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.profile.edit'));

        $user->refresh();

        $this->assertSame('Nouveau Nom', $user->name);
        $this->assertSame('nouveau@example.com', $user->email);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = $this->membre();

        $this->actingAs($user)
            ->put(route('user.profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
                'locale' => 'fr',
                'timezone' => 'Europe/Paris',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_password_can_be_changed_from_the_profile(): void
    {
        $user = $this->membre();

        $this->actingAs($user)
            ->put(route('user.profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'locale' => 'fr',
                'timezone' => 'Europe/Paris',
                'password' => 'nouveau-mot-de-passe',
                'password_confirmation' => 'nouveau-mot-de-passe',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('nouveau-mot-de-passe', $user->refresh()->password));
    }
}
