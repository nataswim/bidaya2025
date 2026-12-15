<?php

namespace App\Services;

use App\Exceptions\AiOptimizerException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Appel de Claude (API Anthropic) avec réponse JSON imposée ; messages d'erreur en français pour l'admin.
 * Utilisé par les boutons « Optimiser avec l'IA » de la boutique (produits et marques).
 */
class ClaudeService
{
    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * Envoie une consigne et renvoie la réponse JSON imposée par le schéma (sorties structurées, output_config.format)
     *
     * @param  array  $properties  propriétés JSON Schema attendues (toutes obligatoires)
     */
    public function json(string $system, string $prompt, array $properties): array
    {
        if (! $this->isConfigured()) {
            throw new AiOptimizerException('Clé Claude absente : ajoutez ANTHROPIC_API_KEY dans le fichier .env.');
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])->timeout(config('services.anthropic.timeout', 60))->acceptJson()->post(config('services.anthropic.api_url'), [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 4000,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'output_config' => ['format' => [
                    'type' => 'json_schema',
                    'schema' => [
                        'type' => 'object',
                        'properties' => $properties,
                        'required' => array_keys($properties),
                        'additionalProperties' => false,
                    ],
                ]],
            ]);
        } catch (ConnectionException) {
            throw new AiOptimizerException('Impossible de joindre Claude. Réessayez dans un instant.');
        }

        if ($response->failed()) {
            throw new AiOptimizerException(match (true) {
                $response->status() === 401 => 'Clé Claude refusée : vérifiez ANTHROPIC_API_KEY dans le .env.',
                $response->status() === 429 => 'Trop de demandes à Claude. Réessayez dans une minute.',
                $response->status() === 400 && str_contains((string) $response->json('error.message'), 'credit') => 'Crédit Claude épuisé : rechargez le compte Anthropic.',
                $response->status() >= 500 => 'Claude est momentanément indisponible. Réessayez dans un instant.',
                default => 'Erreur de Claude : ' . Str::limit((string) $response->json('error.message', 'réponse inattendue'), 200),
            });
        }

        if ($response->json('stop_reason') === 'max_tokens') {
            throw new AiOptimizerException('Réponse de Claude trop longue. Réessayez.');
        }

        // Le JSON est dans le bloc de type « text » (d'autres blocs peuvent le précéder)
        foreach ((array) $response->json('content') as $block) {
            if (($block['type'] ?? null) === 'text') {
                $data = json_decode((string) ($block['text'] ?? ''), true);
                if (is_array($data)) {
                    return $data;
                }
            }
        }

        throw new AiOptimizerException('Réponse de Claude inattendue. Réessayez.');
    }
}
