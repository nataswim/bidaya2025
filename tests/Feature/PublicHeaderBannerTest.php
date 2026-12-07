<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 40 : le bandeau « Mon Espace / Mes Carnets / Ma Planification » est retiré du site public.
 */
class PublicHeaderBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_bandeau_n_apparait_plus_pour_un_membre_connecte(): void
    {
        $role = Role::firstOrCreate(['slug' => 'visitor'], ['name' => 'visitor', 'display_name' => 'Visiteur']);

        $this->actingAs(User::factory()->create(['role_id' => $role->id]))
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('user-top-banner', false)
            ->assertDontSee('Ma Planification')
            ->assertDontSee('Mes Carnets');
    }
}
