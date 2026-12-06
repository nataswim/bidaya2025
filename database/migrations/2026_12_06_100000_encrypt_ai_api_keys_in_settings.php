<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Chiffre les clés API de l'IA déjà enregistrées dans la table settings.
 * Le chiffrement utilise l'APP_KEY du .env de la machine où la migration est lancée.
 */
return new class extends Migration
{
    private array $keys = [
        'ai_text_api_key_gemini',
        'ai_text_api_key_groq',
        'ai_text_api_key_openai',
        'ai_text_api_key_cohere',
        'ai_text_api_key_huggingface',
    ];

    public function up(): void
    {
        // Seules les lignes encore en clair (type string) sont traitées : migration rejouable sans risque
        $rows = DB::table('settings')
            ->whereIn('key', $this->keys)
            ->where('type', 'string')
            ->get(['id', 'key', 'value']);

        foreach ($rows as $row) {
            DB::table('settings')->where('id', $row->id)->update([
                'value' => ($row->value === null || $row->value === '') ? '' : Crypt::encryptString($row->value),
                'type' => 'encrypted',
                'updated_at' => now(),
            ]);
        }

        $this->forgetCache();
    }

    public function down(): void
    {
        $rows = DB::table('settings')
            ->whereIn('key', $this->keys)
            ->where('type', 'encrypted')
            ->get(['id', 'key', 'value']);

        foreach ($rows as $row) {
            try {
                $plain = ($row->value === null || $row->value === '') ? '' : Crypt::decryptString($row->value);
            } catch (DecryptException $e) {
                // APP_KEY différente : la clé ne peut pas être récupérée, elle devra être ressaisie
                $plain = '';
            }

            DB::table('settings')->where('id', $row->id)->update([
                'value' => $plain,
                'type' => 'string',
                'updated_at' => now(),
            ]);
        }

        $this->forgetCache();
    }

    /**
     * Supprimer les anciennes entrées de cache, qui contenaient les clés en clair
     */
    private function forgetCache(): void
    {
        foreach ($this->keys as $key) {
            Cache::forget('setting_' . $key);
            Cache::forget('setting_v2_' . $key);
        }
    }
};
