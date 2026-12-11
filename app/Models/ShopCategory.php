<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Boutique : catégorie (ex. « Matériel de natation »)
 */
class ShopCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'guide', 'faq', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'faq' => 'array',
        'sort_order' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function subcategories(): HasMany
    {
        return $this->hasMany(ShopSubcategory::class)->orderBy('sort_order')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(ShopProduct::class);
    }

    /** Données structurées schema.org « FAQPage » de la FAQ de la catégorie (null si vide) */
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
