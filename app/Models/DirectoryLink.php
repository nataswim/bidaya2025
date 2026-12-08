<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Annuaire : lien (titre, URL, description, icône du site, note de 1 à 5, clics).
 * status : « published » (visible) ou « pending » (proposition d'un membre à valider).
 */
class DirectoryLink extends Model
{
    public const PUBLISHED = 'published';
    public const PENDING = 'pending';

    protected $fillable = [
        'directory_subcategory_id', 'title', 'url', 'description', 'icon_path',
        'stars', 'clicks', 'status', 'sort_order', 'proposed_by',
    ];

    protected $casts = [
        'stars' => 'integer',
        'clicks' => 'integer',
        'sort_order' => 'integer',
    ];

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(DirectorySubcategory::class, 'directory_subcategory_id');
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::PUBLISHED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    /** Domaine affiché sous le titre (ex. « ffnatation.fr ») */
    public function getDomainAttribute(): string
    {
        $host = parse_url($this->url, PHP_URL_HOST) ?: $this->url;

        return preg_replace('/^www\./i', '', $host);
    }

    /** Adresse publique de l'icône du site, ou null (icône par défaut dans la vue) */
    public function getIconUrlAttribute(): ?string
    {
        return $this->icon_path ? Storage::disk('public')->url($this->icon_path) : null;
    }
}
