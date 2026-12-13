<?php

namespace App\Services;

use App\Exceptions\AiOptimizerException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Propose, champ par champ, un texte optimisé pour une fiche produit de la boutique (Claude, API Anthropic).
 * Rien n'est enregistré ici : l'admin voit la proposition et choisit de l'utiliser ou non.
 */
class ShopProductOptimizer
{
    /** Champs optimisables (clé => libellé) */
    public const FIELDS = [
        'title' => 'Titre',
        'description' => 'Description',
        'features' => 'Points clés',
        'review' => 'Points forts et faibles',
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * @param  array  $facts  données actuelles du formulaire (titre, marque, catégorie, description, points…)
     * @return array proposition : ['title'] | ['description'] | ['features' => [...]] | ['pros' => [...], 'cons' => [...]]
     */
    public function propose(string $field, array $facts): array
    {
        if (! isset(self::FIELDS[$field])) {
            throw new AiOptimizerException('Champ inconnu.');
        }
        if (! $this->isConfigured()) {
            throw new AiOptimizerException('Clé Claude absente : ajoutez ANTHROPIC_API_KEY dans le fichier .env.');
        }

        [$instruction, $schema] = $this->task($field);

        $input = $this->call($instruction . "\n\nDonnées de la fiche :\n" . json_encode($this->facts($facts), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $schema);

        return $this->clean($field, $input);
    }

    /** Consignes communes : référencement Google et moteurs IA, sans rien inventer */
    private function system(): string
    {
        return <<<'TXT'
        Tu es rédacteur web pour Nataswim, site français de natation, triathlon et plongée. Tu optimises des fiches produits d'une boutique en affiliation Amazon pour le référencement Google et les moteurs de recherche IA.
        Règles strictes :
        - Écris en français correct, clair et naturel, pour des nageurs et des entraîneurs.
        - N'invente aucune caractéristique, matière, taille, chiffre, certification ou usage absent des données fournies.
        - Aucun prix, promotion, livraison, stock ni mention d'Amazon.
        - Aucune promesse de santé ou de performance garantie, aucun superlatif creux (« le meilleur », « incroyable »).
        - N'affirme jamais avoir testé le produit.
        - Utilise naturellement les mots que les internautes tapent pour ce type de produit (type de produit, marque, usage), sans répétition forcée.
        TXT;
    }

    /** Consigne et format de réponse propres à chaque champ */
    private function task(string $field): array
    {
        // Nombre d'éléments donné dans la consigne (et limité au nettoyage) : pas de minItems / maxItems dans le schéma
        $list = fn (string $what) => [
            'type' => 'array',
            'description' => $what,
            'items' => ['type' => 'string'],
        ];

        return match ($field) {
            'title' => [
                "Propose un titre de fiche produit optimisé : 40 à 80 caractères, sous la forme « Marque + type de produit + modèle + caractéristique utile ». Pas de majuscules à chaque mot, pas de liste de mots-clés.",
                ['title' => ['type' => 'string', 'description' => 'Titre optimisé']],
            ],
            'description' => [
                "Rédige la description de la fiche : 600 à 1 200 caractères, 3 ou 4 courts paragraphes séparés par une ligne vide, sans titre ni liste. Le premier paragraphe dit en une ou deux phrases ce qu'est le produit et pour qui. Ensuite : l'usage en natation (ou triathlon / plongée selon la catégorie), puis comment bien le choisir ou l'utiliser, uniquement d'après les données.",
                ['description' => ['type' => 'string', 'description' => 'Description en texte simple']],
            ],
            'features' => [
                "Réécris les points clés : 4 à 8 points courts (120 caractères au plus chacun), chacun commençant par la caractéristique, reformulés clairement à partir des données uniquement.",
                ['features' => $list('Points clés, un par élément')],
            ],
            'review' => [
                "Propose des points forts et des points faibles tirés uniquement des caractéristiques fournies : 2 à 5 de chaque, 100 caractères au plus chacun. Les points faibles sont des limites ou précautions réelles (ex. taille unique, usage réservé à…), jamais inventées.",
                ['pros' => $list('Points forts'), 'cons' => $list('Points faibles')],
            ],
        };
    }

    /** Données envoyées à l'IA (champs vides retirés) */
    private function facts(array $facts): array
    {
        $keep = ['titre' => 'title', 'marque' => 'brand', 'categorie' => 'category', 'sous_categorie' => 'subcategory',
            'description' => 'description', 'points_cles' => 'features', 'points_forts' => 'pros', 'points_faibles' => 'cons'];
        $out = [];
        foreach ($keep as $label => $key) {
            $value = $facts[$key] ?? null;
            $value = is_string($value) ? Str::limit(trim($value), 6000, '') : $value;
            if (filled($value)) {
                $out[$label] = $value;
            }
        }

        return $out;
    }

    /** Appel de l'API Anthropic ; réponse imposée en JSON (sorties structurées, output_config.format) */
    private function call(string $prompt, array $properties): array
    {
        try {
            $response = Http::withHeaders([
                'x-api-key' => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])->timeout(config('services.anthropic.timeout', 60))->acceptJson()->post(config('services.anthropic.api_url'), [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 4000,
                'system' => $this->system(),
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

    /** Nettoyage et limites, quoi que réponde l'IA */
    private function clean(string $field, array $input): array
    {
        $text = fn ($value, int $max) => Str::limit(trim(strip_tags((string) $value)), $max, '');
        $items = fn ($values, int $count, int $max) => array_values(array_slice(array_unique(array_filter(array_map(
            fn ($v) => $text(is_string($v) ? ltrim($v, "-•* \t") : '', $max),
            (array) $values
        ), fn ($v) => $v !== '' && ! str_contains($v, '€'))), 0, $count));

        $result = match ($field) {
            'title' => ['title' => $text($input['title'] ?? '', 255)],
            'description' => ['description' => preg_replace("/\n{3,}/", "\n\n", $text($input['description'] ?? '', 10000))],
            'features' => ['features' => $items($input['features'] ?? [], 15, 300)],
            'review' => ['pros' => $items($input['pros'] ?? [], 8, 300), 'cons' => $items($input['cons'] ?? [], 8, 300)],
        };

        if (collect($result)->flatten()->filter()->isEmpty()) {
            throw new AiOptimizerException('Claude n\'a rien proposé. Complétez la fiche (titre, points clés) puis réessayez.');
        }

        return $result;
    }
}
