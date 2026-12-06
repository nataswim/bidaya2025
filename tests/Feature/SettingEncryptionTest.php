<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Vérifie que les clés API de l'IA sont chiffrées en base (lot 6).
 */
class SettingEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_cle_api_est_stockee_chiffree_et_relue_en_clair(): void
    {
        Setting::set('ai_text_api_key_gemini', 'cle-secrete-de-test-123', 'encrypted', 'aitext');

        $brut = DB::table('settings')->where('key', 'ai_text_api_key_gemini')->value('value');

        // En base : jamais la valeur en clair
        $this->assertNotSame('cle-secrete-de-test-123', $brut);
        $this->assertStringNotContainsString('cle-secrete', $brut);

        // À la lecture : valeur d'origine
        $this->assertSame('cle-secrete-de-test-123', Setting::get('ai_text_api_key_gemini'));
    }

    public function test_une_cle_vide_reste_vide(): void
    {
        Setting::set('ai_text_api_key_groq', '', 'encrypted', 'aitext');

        $this->assertSame('', Setting::get('ai_text_api_key_groq'));
    }

    public function test_une_valeur_non_dechiffrable_renvoie_la_valeur_par_defaut(): void
    {
        // Simule une clé chiffrée avec une autre APP_KEY
        DB::table('settings')->where('key', 'ai_text_api_key_openai')->update([
            'value' => 'valeur-illisible',
            'type' => 'encrypted',
        ]);

        $this->assertSame('', Setting::get('ai_text_api_key_openai', ''));
    }

    public function test_les_autres_parametres_restent_en_clair(): void
    {
        Setting::set('ai_text_model', 'gemini-1.5-flash', 'string', 'aitext');

        $this->assertSame('gemini-1.5-flash', DB::table('settings')->where('key', 'ai_text_model')->value('value'));
        $this->assertSame('gemini-1.5-flash', Setting::get('ai_text_model'));
    }
}
