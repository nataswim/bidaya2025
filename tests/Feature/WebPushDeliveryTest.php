<?php

namespace Tests\Feature;

use App\Models\AppMessage;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;

/**
 * Lot 36 : envoi réel avec la bibliothèque minishlink/web-push (chiffrement + signature VAPID),
 * le service de notification du navigateur étant simulé.
 */
class WebPushDeliveryTest extends TestCase
{
    use RefreshDatabase;

    /** Clé publique d'un vrai appareil simulé (P-256, base64url) */
    private function devicePublicKey(): string
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $d = openssl_pkey_get_details($key)['ec'];

        // OpenSSL omet parfois un octet nul en tête (environ 1 clé sur 150) : x et y complétés à 32 octets, comme une vraie clé de navigateur
        $x = str_pad($d['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($d['y'], 32, "\0", STR_PAD_LEFT);

        return rtrim(strtr(base64_encode("\x04" . $x . $y), '+/', '-_'), '=');
    }

    private function device(string $endpoint): PushSubscription
    {
        return PushSubscription::create([
            'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'public_key' => $this->devicePublicKey(),
            'auth_token' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
        ]);
    }

    public function test_les_notifications_sont_chiffrees_signees_et_les_appareils_disparus_sont_oublies(): void
    {
        $keys = VAPID::createVapidKeys();
        config(['services.webpush.public_key' => $keys['publicKey'], 'services.webpush.private_key' => $keys['privateKey'],
            'services.webpush.subject' => 'mailto:contact@nataswim.fr']);

        $ok = $this->device('https://push.example.com/ok');
        $gone = $this->device('https://push.example.com/gone');
        $message = AppMessage::create(['title' => 'Test', 'body' => 'Bonjour', 'audience' => 'all']);

        // Service du navigateur simulé : 201 = reçu, 410 = appareil disparu
        $client = new class implements ClientInterface {
            public array $requests = [];
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->requests[] = $request;
                return new Response(str_ends_with((string) $request->getUri(), '/gone') ? 410 : 201);
            }
        };

        $service = new class($client) extends WebPushService {
            public function __construct(private ClientInterface $fakeClient) {}
            protected function client(): WebPush
            {
                $factory = new HttpFactory();
                return new WebPush(['VAPID' => [
                    'subject' => config('services.webpush.subject'),
                    'publicKey' => config('services.webpush.public_key'),
                    'privateKey' => config('services.webpush.private_key'),
                ]], ['TTL' => 86400], $this->fakeClient, $factory, $factory, null, app('log'));
            }
        };

        $result = $service->send($message, PushSubscription::all());

        $this->assertSame(['sent' => 1, 'failed' => 1], $result);
        $this->assertTrue(PushSubscription::whereKey($ok->id)->exists());
        $this->assertFalse(PushSubscription::whereKey($gone->id)->exists());

        $request = $client->requests[0];
        $this->assertSame('aes128gcm', $request->getHeaderLine('Content-Encoding'));
        $this->assertStringStartsWith('vapid t=', $request->getHeaderLine('Authorization'));
        $this->assertGreaterThan(0, strlen((string) $request->getBody()));
    }
}
