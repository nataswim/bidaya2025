<?php

namespace App\Listeners;

use App\Mail\WelcomeMail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Mail;

/**
 * Envoie l'e-mail de bienvenue après l'inscription (écouteur découvert automatiquement).
 */
class SendWelcomeEmail
{
    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (!$user || blank($user->email ?? null)) {
            return;
        }

        try {
            Mail::to($user->email)->send(new WelcomeMail($user));
        } catch (\Throwable $e) {
            report($e); // un problème d'envoi ne doit jamais bloquer l'inscription
        }
    }
}
