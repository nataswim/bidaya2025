<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Alerte envoyée quand la sauvegarde automatique de la base échoue
 */
class BackupFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $errorMessage)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Nataswim] Échec de la sauvegarde de la base de données',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>La sauvegarde automatique de la base de données a échoué le '
                . e(now()->format('d/m/Y à H:i')) . '.</p>'
                . '<p><strong>Erreur :</strong> ' . e($this->errorMessage) . '</p>'
                . '<p>Site : ' . e(config('app.url')) . '</p>'
                . '<p>Pensez à lancer une sauvegarde manuelle si le problème persiste.</p>',
        );
    }
}
