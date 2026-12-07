<?php

namespace App\Services;

use App\Models\AppMessage;
use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Envoi des notifications sur les appareils abonnés (Web Push, bibliothèque minishlink/web-push).
 * Les abonnements expirés (appareil désinstallé, autorisation retirée) sont supprimés automatiquement.
 */
class WebPushService
{
    /** Nombre de notifications envoyées par lot */
    private const BATCH = 100;

    public function isConfigured(): bool
    {
        return filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'));
    }

    /**
     * Envoie un message à une liste d'appareils
     *
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @return array{sent: int, failed: int}
     */
    public function send(AppMessage $message, Collection $subscriptions): array
    {
        $result = ['sent' => 0, 'failed' => 0];

        if (!$this->isConfigured() || $subscriptions->isEmpty()) {
            return $result;
        }

        $webPush = $this->client();
        $payload = json_encode([
            'title' => $message->title,
            'body' => $message->body,
            'url' => $message->url ?: route('home'),
            'tag' => 'nataswim-' . $message->id,
            'icon' => asset('images/pwa/icon-192.png'),
            'badge' => asset('images/pwa/icon-192.png'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($subscriptions->chunk(self::BATCH) as $chunk) {
            foreach ($chunk as $subscription) {
                $webPush->queueNotification(Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding ?: 'aes128gcm',
                ]), $payload);
            }

            foreach ($webPush->flush(self::BATCH) as $report) {
                if ($report->isSuccess()) {
                    $result['sent']++;
                    continue;
                }

                $result['failed']++;

                // Appareil qui n'existe plus : on oublie l'abonnement
                if ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', PushSubscription::hashEndpoint($report->getEndpoint()))->delete();
                }
            }
        }

        return $result;
    }

    protected function client(): WebPush
    {
        return new WebPush(
            ['VAPID' => [
                'subject' => config('services.webpush.subject'),
                'publicKey' => config('services.webpush.public_key'),
                'privateKey' => config('services.webpush.private_key'),
            ]],
            ['TTL' => 86400, 'urgency' => 'normal'],
            logger: app('log') // avertissements de la bibliothèque dans les logs Laravel (jamais d'erreur bloquante)
        );
    }
}
