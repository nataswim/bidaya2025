<?php

namespace Tests\Feature;

use App\Mail\PremiumEndingMail;
use App\Mail\WelcomeMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Lot 31 : rappels avant la fin du Premium, page admin des expirations, e-mail de bienvenue.
 */
class PremiumRemindersTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    public function test_le_rappel_part_a_15_jours_et_a_3_jours_seulement(): void
    {
        Mail::fake();
        Role::firstOrCreate(['slug' => 'visitor'], ['name' => 'visitor', 'display_name' => 'Visiteur']);

        $j15 = $this->userWithRole('user', ['premium_until' => now()->addDays(15)->setTime(12, 0)]);
        $j3 = $this->userWithRole('user', ['premium_until' => now()->addDays(3)->setTime(23, 0)]);
        $j10 = $this->userWithRole('user', ['premium_until' => now()->addDays(10)]);
        $sansDate = $this->userWithRole('user', ['premium_until' => null]);
        $visiteur = $this->userWithRole('visitor', ['premium_until' => now()->addDays(15)]);

        $this->artisan('premium:remind')->assertSuccessful();

        Mail::assertSent(PremiumEndingMail::class, 2);
        Mail::assertSent(PremiumEndingMail::class, fn ($m) => $m->hasTo($j15->email) && $m->daysLeft === 15);
        Mail::assertSent(PremiumEndingMail::class, fn ($m) => $m->hasTo($j3->email) && $m->daysLeft === 3);
        foreach ([$j10, $sansDate, $visiteur] as $other) {
            Mail::assertNotSent(PremiumEndingMail::class, fn ($m) => $m->hasTo($other->email));
        }
    }

    public function test_le_contenu_du_rappel(): void
    {
        $user = $this->userWithRole('user', ['first_name' => 'Léa', 'premium_until' => now()->addDays(3)]);

        $html = (new PremiumEndingMail($user, 3))->render();

        $this->assertStringContainsString('Bonjour Léa', $html);
        $this->assertStringContainsString('3 jour(s)', $html);
        $this->assertStringContainsString(route('payments.index'), $html);
    }

    public function test_la_page_admin_liste_les_premiums_qui_expirent(): void
    {
        $admin = $this->userWithRole('admin');
        $this->userWithRole('user', ['name' => 'Bientot Fini', 'premium_until' => now()->addDays(5)]);
        $this->userWithRole('user', ['name' => 'Tranquille', 'premium_until' => now()->addDays(90)]);
        $this->userWithRole('visitor', ['name' => 'Deja Fini', 'premium_until' => now()->subDays(4)]);

        $this->actingAs($admin)
            ->get(route('admin.premiums.expiring'))
            ->assertOk()
            ->assertSee('Bientot Fini')
            ->assertSee('Deja Fini')
            ->assertDontSee('Tranquille');
    }

    public function test_l_admin_peut_renvoyer_un_rappel_et_un_editeur_n_a_pas_acces(): void
    {
        Mail::fake();
        $membre = $this->userWithRole('user', ['premium_until' => now()->addDays(5)]);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.premiums.remind', $membre))
            ->assertRedirect()
            ->assertSessionHas('success');
        Mail::assertSent(PremiumEndingMail::class, fn ($m) => $m->hasTo($membre->email));

        $this->actingAs($this->userWithRole('editor'))
            ->get(route('admin.premiums.expiring'))
            ->assertForbidden();
    }

    public function test_un_e_mail_de_bienvenue_part_a_l_inscription(): void
    {
        Mail::fake();
        $user = $this->userWithRole('visitor');

        event(new Registered($user));

        Mail::assertSent(WelcomeMail::class, fn ($m) => $m->hasTo($user->email));
        $this->assertStringContainsString(route('user.dashboard'), (new WelcomeMail($user))->render());
    }
}
