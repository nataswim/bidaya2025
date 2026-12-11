<?php

namespace App\Services;

use App\Exceptions\AmazonApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Creators API Amazon (remplace PA-API 5 depuis 2026) : lecture d'un produit (getItems) et recherche (searchItems).
 * Jeton OAuth 2.0 (client_credentials) gardé en cache 55 min. Utilisée seulement dans l'admin de la Boutique.
 */
class AmazonCreatorsService
{
    private const TOKEN_CACHE = 'amazon_creators_token';

    /** Données demandées à Amazon : titre, marque, points clés, image principale */
    private const RESOURCES = [
        'itemInfo.title',
        'itemInfo.byLineInfo',
        'itemInfo.features',
        'images.primary.large',
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.amazon.credential_id'))
            && filled(config('services.amazon.credential_secret'))
            && filled(config('services.amazon.tag'));
    }

    /** Un produit par son ASIN : [asin, title, brand, features[], image, detail_url] ou null s'il est introuvable */
    public function getItem(string $asin): ?array
    {
        return $this->getItems([$asin])[strtoupper($asin)] ?? null;
    }

    /** Plusieurs produits (10 au plus par appel Amazon), indexés par ASIN */
    public function getItems(array $asins): array
    {
        $found = [];
        foreach (array_chunk(array_values(array_unique(array_map('strtoupper', $asins))), 10) as $chunk) {
            $json = $this->call('getItems', [
                'itemIds' => $chunk,
                'itemIdType' => 'ASIN',
                'resources' => self::RESOURCES,
            ]);
            // Clé de la réponse : itemsResult (forme PA-API) ou itemResults selon les exemples de la documentation
            $items = data_get($json, 'itemsResult.items') ?? data_get($json, 'itemResults.items') ?? [];
            foreach ($items as $item) {
                $product = $this->normalize($item);
                $found[$product['asin']] = $product;
            }
        }

        return $found;
    }

    /** Recherche par mots-clés : ['items' => [...], 'total' => int] (10 résultats par page, pages 1 à 10) */
    public function search(string $keywords, int $page = 1): array
    {
        $json = $this->call('searchItems', [
            'keywords' => $keywords,
            'itemCount' => 10,
            'itemPage' => max(1, min(10, $page)),
            'resources' => self::RESOURCES,
        ]);

        return [
            'items' => array_map(fn ($item) => $this->normalize($item), data_get($json, 'searchResult.items', [])),
            'total' => (int) data_get($json, 'searchResult.totalResultCount', 0),
        ];
    }

    /** Vérifie les identifiants et l'accès (recherche minimale) ; renvoie true ou lève une AmazonApiException */
    public function testConnection(): bool
    {
        Cache::forget(self::TOKEN_CACHE);
        $this->call('searchItems', ['keywords' => 'natation', 'itemCount' => 1, 'resources' => ['itemInfo.title']]);

        return true;
    }

    private function normalize(array $item): array
    {
        return [
            'asin' => strtoupper((string) ($item['asin'] ?? '')),
            'title' => trim((string) data_get($item, 'itemInfo.title.displayValue', '')),
            'brand' => data_get($item, 'itemInfo.byLineInfo.brand.displayValue')
                ?? data_get($item, 'itemInfo.byLineInfo.manufacturer.displayValue'),
            'features' => array_values(array_filter(array_map('trim', (array) data_get($item, 'itemInfo.features.displayValues', [])))),
            'image' => data_get($item, 'images.primary.large.url') ?? data_get($item, 'images.primary.medium.url'),
            'detail_url' => $item['detailPageURL'] ?? null,
        ];
    }

    /** Appel à la Creators API (une nouvelle tentative avec un nouveau jeton si le jeton est refusé) */
    private function call(string $operation, array $body, bool $retry = true): array
    {
        if (! $this->isConfigured()) {
            throw new AmazonApiException('Connexion Amazon non configurée : ajoutez AMAZON_CREATORS_CREDENTIAL_ID et AMAZON_CREATORS_CREDENTIAL_SECRET dans le fichier .env.');
        }

        $marketplace = config('services.amazon.marketplace');
        $body += [
            'partnerTag' => config('services.amazon.tag'),
            'marketplace' => $marketplace,
            'languagesOfPreference' => ['fr_FR'],
        ];

        try {
            $response = Http::timeout(15)
                ->withToken($this->token())
                ->withHeaders(['x-marketplace' => $marketplace])
                ->asJson()
                ->post(rtrim(config('services.amazon.api_url'), '/') . '/' . $operation, $body);
        } catch (ConnectionException) {
            throw new AmazonApiException('Amazon ne répond pas pour le moment. Réessayez dans quelques instants.');
        }

        if ($response->status() === 401 && $retry) {
            Cache::forget(self::TOKEN_CACHE);

            return $this->call($operation, $body, false);
        }

        if ($response->failed()) {
            throw new AmazonApiException($this->errorMessage($response));
        }

        return $response->json() ?? [];
    }

    private function token(): string
    {
        return Cache::remember(self::TOKEN_CACHE, now()->addMinutes(55), function () {
            try {
                $response = Http::timeout(15)->asJson()->post(config('services.amazon.token_url'), [
                    'grant_type' => 'client_credentials',
                    'client_id' => config('services.amazon.credential_id'),
                    'client_secret' => config('services.amazon.credential_secret'),
                    'scope' => 'creatorsapi::default',
                ]);
            } catch (ConnectionException) {
                throw new AmazonApiException('Amazon ne répond pas pour le moment. Réessayez dans quelques instants.');
            }

            $token = $response->json('access_token');
            if ($response->failed() || ! $token) {
                throw new AmazonApiException('Identifiants Creators API refusés par Amazon : vérifiez AMAZON_CREATORS_CREDENTIAL_ID et AMAZON_CREATORS_CREDENTIAL_SECRET (identifiants de version 3).');
            }

            return $token;
        });
    }

    private function errorMessage(Response $response): string
    {
        $reason = $response->json('reason') ?? $response->json('errors.0.code') ?? $response->json('__type') ?? '';
        $detail = $response->json('message') ?? $response->json('errors.0.message') ?? '';

        return match (true) {
            str_contains($reason, 'AssociateNotEligible') => 'Compte Partenaires non éligible à la Creators API pour le moment (10 ventes expédiées sur les 30 derniers jours sont nécessaires).',
            $response->status() === 429 || str_contains($reason, 'TooManyRequests') => 'Trop de demandes envoyées à Amazon. Patientez quelques secondes puis réessayez.',
            str_contains($reason, 'InvalidPartnerTag') => 'Le tag Partenaire (AMAZON_ASSOCIATE_TAG) n\'est pas reconnu pour amazon.fr.',
            str_contains($reason, 'ItemNotAccessible') || str_contains($reason, 'InvalidParameterValue') => 'Produit introuvable ou non disponible via l\'API Amazon.',
            default => 'Erreur Amazon (' . $response->status() . ')' . ($detail ? ' : ' . $detail : '.'),
        };
    }
}
