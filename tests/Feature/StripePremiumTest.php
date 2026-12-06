<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie le passage premium automatique via le webhook Stripe et l'expiration (lot 7).
 */
class StripePremiumTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test_nataswim';

    protected function setUp(): void
    {
        parent::setUp();

        config(['stripe.webhook_secret' => self::SECRET]);

        foreach (['admin', 'editor', 'user', 'visitor'] as $slug) {
            Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);
        }
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        return User::factory()->create(array_merge(
            ['role_id' => Role::where('slug', $slug)->value('id')],
            $attributes
        ));
    }

    /**
     * Envoie un événement checkout.session.completed signé comme le ferait Stripe
     */
    private function sendCheckoutCompleted(array $session, ?string $secret = null)
    {
        $payload = json_encode([
            'id' => 'evt_test_' . uniqid(),
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => ['object' => array_merge([
                'id' => 'cs_test_' . uniqid(),
                'object' => 'checkout.session',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_' . uniqid(),
                'amount_subtotal' => 4500,
                'amount_total' => 4500,
                'currency' => 'eur',
                'client_reference_id' => null,
                'customer_details' => ['email' => 'inconnu@example.com'],
            ], $session)],
        ]);

        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret ?? self::SECRET);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    public function test_un_visiteur_devient_premium_via_client_reference_id(): void
    {
        $user = $this->userWithRole('visitor');

        $this->sendCheckoutCompleted(['client_reference_id' => (string) $user->id])->assertOk();

        $user->refresh();
        $this->assertSame('user', $user->role->slug);
        $this->assertTrue($user->premium_until->between(now()->addMonths(3)->subMinute(), now()->addMonths(3)->addMinute()));

        $payment = Payment::where('user_id', $user->id)->first();
        $this->assertSame('3_months', $payment->plan_type);
        $this->assertSame('completed', $payment->status);
        $this->assertSame('approved', $payment->admin_status);
    }

    public function test_le_compte_est_retrouve_par_e_mail_si_pas_de_reference(): void
    {
        $user = $this->userWithRole('visitor', ['email' => 'nageur@example.com']);

        $this->sendCheckoutCompleted([
            'amount_subtotal' => 9600,
            'amount_total' => 9600,
            'customer_details' => ['email' => 'nageur@example.com'],
        ])->assertOk();

        $user->refresh();
        $this->assertSame('user', $user->role->slug);
        $this->assertTrue($user->premium_until->between(now()->addMonths(12)->subMinute(), now()->addMonths(12)->addMinute()));
    }

    public function test_un_meme_evenement_n_est_traite_qu_une_fois(): void
    {
        $user = $this->userWithRole('visitor');
        $session = ['client_reference_id' => (string) $user->id, 'payment_intent' => 'pi_test_doublon'];

        $this->sendCheckoutCompleted($session)->assertOk();
        $premiumUntil = $user->fresh()->premium_until;

        $this->sendCheckoutCompleted($session)->assertOk();

        $this->assertSame(1, Payment::where('user_id', $user->id)->count());
        $this->assertTrue($premiumUntil->equalTo($user->fresh()->premium_until));
    }

    public function test_un_renouvellement_prolonge_la_date_de_fin(): void
    {
        $finActuelle = now()->addMonth()->startOfSecond();
        $user = $this->userWithRole('user', ['premium_until' => $finActuelle]);

        $this->sendCheckoutCompleted([
            'client_reference_id' => (string) $user->id,
            'amount_subtotal' => 6600,
            'amount_total' => 6600,
        ])->assertOk();

        $this->assertTrue($user->fresh()->premium_until->equalTo($finActuelle->copy()->addMonthsNoOverflow(6)));
    }

    public function test_un_admin_qui_paie_garde_son_role(): void
    {
        $admin = $this->userWithRole('admin');

        $this->sendCheckoutCompleted(['client_reference_id' => (string) $admin->id])->assertOk();

        $this->assertSame('admin', $admin->fresh()->role->slug);
    }

    public function test_une_signature_invalide_est_refusee(): void
    {
        $user = $this->userWithRole('visitor');

        $this->sendCheckoutCompleted(['client_reference_id' => (string) $user->id], 'whsec_mauvais_secret')
            ->assertStatus(400);

        $this->assertSame('visitor', $user->fresh()->role->slug);
        $this->assertSame(0, Payment::count());
    }

    public function test_un_paiement_sans_compte_correspondant_ne_cree_rien(): void
    {
        $this->sendCheckoutCompleted([])->assertOk();

        $this->assertSame(0, Payment::count());
    }

    public function test_les_premiums_expires_repassent_en_visiteur(): void
    {
        $expire = $this->userWithRole('user', ['premium_until' => now()->subDay()]);
        $actif = $this->userWithRole('user', ['premium_until' => now()->addDay()]);
        $sansDate = $this->userWithRole('user', ['premium_until' => null]);
        $admin = $this->userWithRole('admin', ['premium_until' => now()->subDay()]);

        $this->artisan('premium:expire')->assertSuccessful();

        $this->assertSame('visitor', $expire->fresh()->role->slug);
        $this->assertSame('user', $actif->fresh()->role->slug);
        $this->assertSame('user', $sansDate->fresh()->role->slug);
        $this->assertSame('admin', $admin->fresh()->role->slug);
    }
}
