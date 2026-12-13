<?php

namespace App\Models;

use App\Support\AmazonLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Boutique : produit Amazon (affiliation). Pas de prix affiché : boutons « Voir le prix » et « Détails » vers Amazon.
 */
class ShopProduct extends Model
{
    protected $fillable = [
        'shop_category_id', 'shop_subcategory_id', 'shop_brand_id', 'is_featured', 'asin', 'title', 'slug', 'brand', 'description',
        'features', 'image_url', 'image_path', 'status', 'sort_order', 'imported_at', 'rating', 'pros', 'cons',
    ];

    protected $casts = [
        'features' => 'array',
        'pros' => 'array',
        'is_featured' => 'boolean',
        'cons' => 'array',
        'rating' => 'integer',
        'sort_order' => 'integer',
        'clicks' => 'integer',
        'imported_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ShopCategory::class, 'shop_category_id');
    }

    /** Fiche de la marque (le texte « brand » reste le nom affiché) */
    public function brandPage(): BelongsTo
    {
        return $this->belongsTo(ShopBrand::class, 'shop_brand_id');
    }

    /** Page de la marque si elle est active, sinon null */
    public function getBrandUrlAttribute(): ?string
    {
        return $this->brandPage?->is_active ? route('shop.brand', $this->brandPage) : null;
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(ShopSubcategory::class, 'shop_subcategory_id');
    }

    /** Produits visibles : publiés, dans une catégorie active */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }

    /** Clé du cache du bandeau défilant au-dessus du pied de page */
    public const MARQUEE_CACHE = 'shop_marquee_v1';

    /** Nombre de produits au plus dans le bandeau défilant */
    public const MARQUEE_LIMIT = 16;

    protected static function booted(): void
    {
        // Bandeau à jour dès qu'un produit est enregistré ou supprimé
        static::saved(fn () => Cache::forget(self::MARQUEE_CACHE));
        static::deleted(fn () => Cache::forget(self::MARQUEE_CACHE));
    }

    /**
     * Produits « À la une » publiés et avec image, pour le bandeau défilant (cache 10 min)
     *
     * @return Collection<int, array{title: string, url: string, image: string}>
     */
    public static function marquee(): Collection
    {
        return Cache::remember(self::MARQUEE_CACHE, 600, fn () => static::visible()
            ->where('is_featured', true)
            ->where(fn ($q) => $q->whereNotNull('image_path')->orWhereNotNull('image_url'))
            ->ordered()->limit(self::MARQUEE_LIMIT)->get()
            ->map(fn (self $p) => ['title' => $p->title, 'url' => route('shop.show', $p), 'image' => $p->image])
            ->filter(fn (array $item) => filled($item['image']))
            ->values());
    }

    /** Lien d'affiliation Amazon (avec le tag du site) */
    public function getAffiliateUrlAttribute(): string
    {
        return AmazonLink::affiliateUrl($this->asin);
    }

    /** Image affichée : photo personnelle si présente, sinon image Amazon */
    public function getImageAttribute(): ?string
    {
        if ($this->image_path) {
            return asset('storage/' . $this->image_path);
        }

        return $this->image_url ?: null;
    }

    /** Adresse complète de l'image (partage sur les réseaux sociaux, données structurées) */
    public function getImageAbsoluteAttribute(): ?string
    {
        $image = $this->image;

        return $image && ! str_starts_with($image, 'http') ? url($image) : $image;
    }

    /**
     * Données structurées schema.org « Product » avec l'avis Nataswim (note, points forts, points faibles).
     * Sans prix : l'avis éditorial suffit à Google pour les extraits enrichis produit.
     */
    public function schema(): array
    {
        $notes = fn (?array $items) => [
            '@type' => 'ItemList',
            'itemListElement' => collect($items)->values()->map(fn ($item, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item,
            ])->all(),
        ];

        $schema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => route('shop.show', $this) . '#product',
            'name' => $this->title,
            'url' => route('shop.show', $this),
            'image' => $this->image_absolute,
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $this->description)) ?: implode(' ', (array) $this->features), 500),
            'brand' => $this->brand ? array_filter(['@type' => 'Brand', 'name' => $this->brand, 'url' => $this->brand_url]) : null,
            'category' => $this->subcategory?->name ?? $this->category?->name,
        ]);

        if ($this->rating) {
            $schema['review'] = array_filter([
                '@type' => 'Review',
                'name' => 'Avis Nataswim : ' . $this->title,
                'author' => ['@type' => 'Person', 'name' => config('services.amazon.review_author')],
                'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
                'datePublished' => $this->updated_at?->toDateString(),
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $this->rating, 'bestRating' => 5, 'worstRating' => 1],
                'positiveNotes' => ! empty($this->pros) ? $notes($this->pros) : null,
                'negativeNotes' => ! empty($this->cons) ? $notes($this->cons) : null,
            ]);
        }

        return $schema;
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
