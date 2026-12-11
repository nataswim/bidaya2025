<?php

namespace App\Models\Concerns;

/**
 * FAQ (colonne JSON « faq » : [{q, a}, …]) en données structurées schema.org « FAQPage »
 */
trait HasFaqSchema
{
    public function faqSchema(): ?array
    {
        if (empty($this->faq)) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($this->faq)->map(fn ($item) => [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
            ])->values()->all(),
        ];
    }
}
