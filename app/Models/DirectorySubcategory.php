<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Annuaire : sous-catégorie d'une catégorie (ex. « Portails de technique générale »)
 */
class DirectorySubcategory extends Model
{
    protected $fillable = ['directory_category_id', 'name', 'slug', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DirectoryCategory::class, 'directory_category_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(DirectoryLink::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
