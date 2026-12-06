<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group'];

    /**
     * Préfixe du cache : on y stocke la valeur brute (chiffrée si besoin),
     * jamais une clé API en clair.
     */
    private const CACHE_PREFIX = 'setting_v2_';

    /**
     * Récupérer une valeur depuis la base
     */
    public static function get(string $key, $default = null)
    {
        $setting = Cache::remember(self::CACHE_PREFIX . $key, 3600, function () use ($key) {
            return self::where('key', $key)->first(['value', 'type'])?->only(['value', 'type']);
        });

        if (!$setting) {
            return $default;
        }

        // Convertir selon le type
        return match ($setting['type']) {
            'boolean' => filter_var($setting['value'], FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $setting['value'],
            'json' => json_decode($setting['value'], true),
            'encrypted' => self::decryptValue($key, $setting['value'], $default),
            default => $setting['value'],
        };
    }

    /**
     * Définir une valeur
     */
    public static function set(string $key, $value, string $type = 'string', string $group = 'general'): void
    {
        // Convertir la valeur selon le type
        $valueToStore = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value),
            'encrypted' => ($value === null || $value === '') ? '' : Crypt::encryptString((string) $value),
            default => (string) $value,
        };

        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $valueToStore,
                'type' => $type,
                'group' => $group
            ]
        );

        // Vider le cache
        Cache::forget(self::CACHE_PREFIX . $key);
    }

    /**
     * Récupérer tous les paramètres d'un groupe
     */
    public static function getGroup(string $group): array
    {
        return self::where('group', $group)
            ->get()
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * Déchiffrer une valeur ; renvoie la valeur par défaut si l'APP_KEY a changé
     */
    private static function decryptValue(string $key, ?string $value, $default)
    {
        if ($value === null || $value === '') {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException $e) {
            Log::warning("Setting [{$key}] : déchiffrement impossible (APP_KEY modifiée ?)");

            return $default;
        }
    }
}
