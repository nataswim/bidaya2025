<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Génère les clés VAPID des notifications. À faire UNE SEULE FOIS :
 * changer les clés sur le serveur désabonne tous les appareils.
 */
class GenerateVapidKeys extends Command
{
    protected $signature = 'push:vapid';

    protected $description = 'Génère les clés VAPID à copier dans le fichier .env (notifications de l\'application)';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();

        $this->line('Copiez ces lignes dans le .env (les MÊMES sur le MacBook et sur le serveur) :');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['privateKey']);
        $this->newLine();
        $this->warn('Ne changez plus ces clés ensuite : les appareils déjà abonnés ne recevraient plus rien.');

        return self::SUCCESS;
    }
}
