<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PremiumService
{
    /**
     * Traite une session Stripe Checkout payée (issue d'un Payment Link)
     */
    public function handleCheckoutSession(object $session): void
    {
        if (($session->payment_status ?? null) !== 'paid') {
            return;
        }

        $reference = $session->payment_intent ?? $session->id;

        // Stripe peut renvoyer le même événement plusieurs fois : on ne le traite qu'une fois
        if (Payment::where('stripe_payment_intent_id', $reference)->exists()) {
            return;
        }

        $planType = $this->planFromAmount((int) ($session->amount_subtotal ?? 0));

        if (!$planType) {
            Log::warning("Stripe webhook : aucun plan ne correspond au montant {$session->amount_subtotal} (session {$session->id})");
            return;
        }

        $user = $this->findUser($session);

        if (!$user) {
            $email = $session->customer_details->email ?? 'inconnu';
            Log::warning("Stripe webhook : aucun compte trouvé pour {$email} (session {$session->id}) — à traiter manuellement");
            return;
        }

        DB::transaction(function () use ($session, $reference, $planType, $user) {
            Payment::create([
                'user_id' => $user->id,
                'plan_type' => $planType,
                'amount_paid' => (int) $session->amount_total,
                'currency' => $session->currency ?? 'eur',
                'stripe_payment_intent_id' => $reference,
                'status' => 'completed',
                'admin_status' => 'approved',
                'processed_at' => now(),
                'admin_notes' => 'Validation automatique (webhook Stripe)',
            ]);

            $this->grantPremium($user, (int) config("stripe.plans.{$planType}.duration_months"));
        });
    }

    /**
     * Donne ou prolonge l'accès premium d'un utilisateur
     */
    public function grantPremium(User $user, int $months): void
    {
        // Renouvellement avant expiration : on prolonge à partir de la date de fin actuelle
        $start = ($user->premium_until && $user->premium_until->isFuture())
            ? $user->premium_until->copy()
            : now();

        $user->premium_until = $start->addMonthsNoOverflow($months);

        // Seul un visiteur passe au rôle premium ; un admin ou un éditeur garde son rôle
        $currentSlug = $user->role?->slug;

        if ($currentSlug === null || $currentSlug === 'visitor') {
            $premiumRole = Role::where('slug', 'user')->first();

            if ($premiumRole) {
                $user->role_id = $premiumRole->id;
            }
        }

        $user->save();
    }

    /**
     * Retrouve le plan à partir du montant avant réduction (config/stripe.php)
     */
    private function planFromAmount(int $amount): ?string
    {
        foreach (config('stripe.plans', []) as $type => $plan) {
            if ((int) $plan['price'] === $amount) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Retrouve le compte : identifiant passé dans le lien, sinon e-mail saisi chez Stripe
     */
    private function findUser(object $session): ?User
    {
        $reference = $session->client_reference_id ?? null;

        if ($reference && ctype_digit((string) $reference)) {
            $user = User::find((int) $reference);

            if ($user) {
                return $user;
            }
        }

        $email = $session->customer_details->email ?? null;

        return $email ? User::where('email', $email)->first() : null;
    }
}
