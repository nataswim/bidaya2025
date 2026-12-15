<?php

namespace App\Models;

use App\Models\Concerns\HasFaqSchema;
use App\Support\AmazonLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Boutique : marque (page publique /boutique/marque/{slug} avec logo, description, liens, guide, FAQ et produits)
 */
class ShopBrand extends Model
{
    use HasFaqSchema;

    protected $fillable = [
        'name', 'slug', 'logo_path', 'description', 'website_url', 'amazon_url', 'guide', 'faq', 'sort_order', 'is_active', 'is_featured',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'faq' => 'array',
        'sort_order' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function products(): HasMany
    {
        return $this->hasMany(ShopProduct::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** Adresse complète du logo, ou null */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? url('storage/' . $this->logo_path) : null;
    }

    /** Boutique de la marque sur Amazon, avec le tag d'affiliation du site */
    public function getAmazonAffiliateUrlAttribute(): ?string
    {
        return $this->amazon_url ? AmazonLink::withTag($this->amazon_url) : null;
    }

    /**
     * Marque correspondant à un nom (sans tenir compte des accents ni des majuscules) ;
     * créée si elle n'existe pas encore. Null si le nom est vide.
     */
    public static function resolve(?string $name): ?self
    {
        $name = trim((string) $name);
        $slug = Str::slug($name);
        if ($slug === '') {
            return null;
        }

        return static::firstOrCreate(['slug' => Str::limit($slug, 140, '')], ['name' => Str::limit($name, 120, ''), 'is_active' => true]);
    }

    /** Données structurées schema.org « Brand » de la page marque */
    public function schema(): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Brand',
            '@id' => route('shop.brand', $this) . '#brand',
            'name' => $this->name,
            'url' => route('shop.brand', $this),
            'logo' => $this->logo_url,
            'description' => $this->description ? Str::limit(trim(strip_tags($this->description)), 500) : null,
            'sameAs' => array_values(array_filter([$this->website_url])),
        ]);
    }
}
