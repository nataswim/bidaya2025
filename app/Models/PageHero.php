<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bandeau de titre d'une page principale de rubrique (/articles, /fiches…), modifiable dans l'admin
 */
class PageHero extends Model
{
    protected $fillable = ['key', 'hero_video_type', 'hero_video', 'hero_color'];

    /** Réglage d'une page, sans écriture en base s'il n'existe pas encore */
    public static function for(string $key): self
    {
        return static::firstOrNew(['key' => $key]);
    }
}
