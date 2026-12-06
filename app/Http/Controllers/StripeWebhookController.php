<?php

namespace App\Http\Controllers;

use App\Services\PremiumService;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    /**
     * Reçoit les événements Stripe (signature vérifiée avec STRIPE_WEBHOOK_SECRET)
     */
    public function __invoke(Request $request, PremiumService $premiumService)
    {
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                (string) config('stripe.webhook_secret')
            );
        } catch (\UnexpectedValueException|SignatureVerificationException $e) {
            return response('Signature invalide', 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $premiumService->handleCheckoutSession($event->data->object);
        }

        // Toujours 200 pour un événement authentique, sinon Stripe le renvoie en boucle
        return response('OK', 200);
    }
}
