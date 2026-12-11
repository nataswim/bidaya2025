<?php

namespace App\Models;

use App\Support\AmazonLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Boutique : produit Amazon (affiliation). Pas de prix affiché : boutons « Voir le prix » et « Détails » vers Amazon.
 */
class ShopProduct extends Model
{
    protected $fillable = [
        'shop_category_id', 'shop_subcategory_id', 'asin', 'title', 'slug', 'brand', 'description',
        'features', 'image_url', 'image_path', 'status', 'sort_order', 'imported_at',
    ];

    protected $casts = [
        'features' => 'array',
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

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
