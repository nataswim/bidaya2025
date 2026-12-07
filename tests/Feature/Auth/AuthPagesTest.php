<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Pages d'authentification (lot 22) : formulaires visibles, bonnes routes, messages en français.
 */
class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_formulaire_mot_de_passe_oublie_s_affiche(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Mot de passe oublié ?')
            ->assertSee('action="' . route('password.email') . '"', false)
            ->assertSee('Envoyer le lien');
    }

    public function test_demander_un_lien_affiche_un_message_en_francais(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', 'Un lien de réinitialisation vient de vous être envoyé par e-mail.');
    }

    public function test_une_adresse_inconnue_affiche_une_erreur_en_francais(): void
    {
        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'inconnu@example.com'])
            ->assertSessionHasErrors(['email' => 'Aucun compte ne correspond à cette adresse e-mail.']);
    }

    public function test_l_e_mail_de_reinitialisation_est_en_francais(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Réinitialisation de votre mot de passe'
                && $mail->actionText === 'Choisir un nouveau mot de passe';
        });
    }

    public function test_le_formulaire_nouveau_mot_de_passe_envoie_vers_la_bonne_route(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $this->get('/reset-password/' . $notification->token)
                ->assertOk()
                ->assertSee('action="' . route('password.store') . '"', false)
                ->assertDontSee('action="' . route('password.update') . '"', false)
                ->assertSee('name="password_confirmation"', false);

            return true;
        });
    }

    public function test_la_page_de_confirmation_du_mot_de_passe_s_affiche(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/confirm-password')
            ->assertOk()
            ->assertSee('Confirmez votre mot de passe')
            ->assertSee('name="password"', false);
    }

    public function test_la_page_de_verification_de_l_e_mail_s_affiche(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/verify-email')
            ->assertOk()
            ->assertSee('Vérifiez votre adresse e-mail')
            ->assertSee("Renvoyer l'e-mail de vérification", false);
    }
}
