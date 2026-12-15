<?php

namespace App\Services;

use App\Exceptions\AiOptimizerException;
use Illuminate\Support\Str;

/**
 * Propose, champ par champ, la description, le guide ou la FAQ d'une marque de la boutique (Claude).
 * Rien n'est enregistré ici : l'admin voit la proposition et choisit de l'utiliser ou non.
 */
class ShopBrandOptimizer
{
    /** Champs optimisables (clé => libellé) */
    public const FIELDS = [
        'description' => 'Description',
        'guide' => 'Guide de la marque',
        'faq' => 'Questions fréquentes',
    ];

    public function __construct(private ClaudeService $claude)
    {
    }

    public function isConfigured(): bool
    {
        return $this->claude->isConfigured();
    }

    /**
     * @param  array  $facts  nom, site officiel, textes actuels, produits et catégories de la marque dans la boutique
     * @return array ['description'] | ['guide'] | ['faq' => [['q' => …, 'a' => …], …]]
     */
    public function propose(string $field, array $facts): array
    {
        if (! isset(self::FIELDS[$field])) {
            throw new AiOptimizerException('Champ inconnu.');
        }

        [$instruction, $schema] = $this->task($field);

        $input = $this->claude->json($this->system(), $instruction . "\n\nDonnées de la marque :\n" . json_encode($this->facts($facts), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $schema);

        return $this->clean($field, $input);
    }

    /** Consignes communes : connaissances sûres seulement, produits de la boutique comme base */
    private function system(): string
    {
        return <<<'TXT'
        Tu es rédacteur web pour Nataswim, site français de natation, triathlon et plongée. Tu rédiges la page d'une marque dans une boutique en affiliation Amazon, pour le référencement Google et les moteurs de recherche IA.
        Règles strictes :
        - Écris en français correct, clair et naturel, pour des nageurs et des entraîneurs.
        - Appuie-toi d'abord sur les produits et catégories de la marque présents dans la boutique (fournis).
        - Tu peux utiliser ce que tu sais de façon certaine sur la marque (spécialité, gammes connues). N'écris aucune date, aucun chiffre, aucun pays d'origine, aucune récompense ni aucun athlète sponsorisé dont tu n'es pas certain ; dans le doute, ne le mentionne pas.
        - Aucun prix, promotion, livraison ni stock ; ne parle pas d'Amazon.
        - Aucune promesse de santé ou de performance garantie, aucun superlatif creux (« le meilleur », « incroyable »).
        - N'affirme jamais avoir testé les produits.
        TXT;
    }

    /** Consigne et format de réponse propres à chaque champ */
    private function task(string $field): array
    {
        return match ($field) {
            'description' => [
                "Rédige la description de la marque : 400 à 900 caractères, 2 ou 3 courts paragraphes séparés par une ligne vide, sans titre ni liste. Dis ce qu'est la marque et sa spécialité, les types de produits qu'on trouve dans la boutique, et à quels nageurs ils s'adressent.",
                ['description' => ['type' => 'string', 'description' => 'Description en texte simple']],
            ],
            'guide' => [
                "Rédige le guide de la marque : 1 000 à 2 500 caractères, en paragraphes courts séparés par une ligne vide, sans titre markdown ni symbole. Explique comment choisir parmi les produits de la marque présents dans la boutique (par catégorie : usage, niveau, taille ou ajustement), avec des conseils pratiques.",
                ['guide' => ['type' => 'string', 'description' => 'Guide en texte simple']],
            ],
            'faq' => [
                "Propose 4 à 6 questions fréquentes que les internautes se posent sur cette marque et ses produits présents dans la boutique, avec une réponse courte et utile (400 caractères au plus) pour chacune. Évite les questions sur le prix, la livraison ou les retours.",
                ['faq' => [
                    'type' => 'array',
                    'description' => 'Questions et réponses',
                    'items' => [
                        'type' => 'object',
                        'properties' => ['q' => ['type' => 'string'], 'a' => ['type' => 'string']],
                        'required' => ['q', 'a'],
                        'additionalProperties' => false,
                    ],
                ]],
            ],
        };
    }

    /** Données envoyées à l'IA (champs vides retirés) */
    private function facts(array $facts): array
    {
        $keep = ['marque' => 'name', 'site_officiel' => 'website_url', 'description_actuelle' => 'description',
            'guide_actuel' => 'guide', 'faq_actuelle' => 'faq', 'categories_dans_la_boutique' => 'categories', 'produits_dans_la_boutique' => 'products'];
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

    /** Nettoyage et limites, quoi que réponde l'IA */
    private function clean(string $field, array $input): array
    {
        $text = fn ($value, int $max) => Str::limit(trim(strip_tags((string) $value)), $max, '');
        $paragraphs = fn ($value, int $max) => preg_replace("/\n{3,}/", "\n\n", $text($value, $max));

        $result = match ($field) {
            'description' => ['description' => $paragraphs($input['description'] ?? '', 5000)],
            'guide' => ['guide' => $paragraphs($input['guide'] ?? '', 20000)],
            'faq' => ['faq' => collect($input['faq'] ?? [])
                ->filter(fn ($item) => is_array($item))
                ->map(fn ($item) => ['q' => $text($item['q'] ?? '', 255), 'a' => $text($item['a'] ?? '', 2000)])
                ->filter(fn ($item) => $item['q'] !== '' && $item['a'] !== '' && ! str_contains($item['q'] . $item['a'], '€'))
                ->unique('q')->take(10)->values()->all()],
        };

        if (collect($result)->flatten()->filter()->isEmpty()) {
            throw new AiOptimizerException('Claude n\'a rien proposé. Ajoutez des produits à la marque ou complétez sa fiche, puis réessayez.');
        }

        return $result;
    }
}
