<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Rappel envoyé à un membre Premium dont l'accès se termine bientôt
 */
class PremiumEndingMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public int $daysLeft)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->daysLeft > 0
                ? "Votre accès Premium Nataswim se termine dans {$this->daysLeft} jour(s)"
                : 'Votre accès Premium Nataswim se termine aujourd\'hui',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.premium-ending');
    }
}
