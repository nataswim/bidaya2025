<?php

namespace Tests\Feature;

use App\Models\SitemapUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Vérifie la mise à jour automatique du sitemap (lot 8).
 */
class SitemapAutoTest extends TestCase
{
    use RefreshDatabase;

    private ?string $sitemapOriginal = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Préserver le sitemap.xml local pendant le test
        $path = public_path('sitemap.xml');
        $this->sitemapOriginal = File::exists($path) ? File::get($path) : null;
    }

    protected function tearDown(): void
    {
        $path = public_path('sitemap.xml');

        $this->sitemapOriginal === null
            ? File::delete($path)
            : File::put($path, $this->sitemapOriginal);

        parent::tearDown();
    }

    public function test_un_contenu_qui_n_existe_plus_est_retire_du_sitemap(): void
    {
        $orphelin = SitemapUrl::create([
            'url' => config('app.url') . '/articles/article-supprime',
            'type' => 'dynamic',
            'source' => 'posts',
            'source_id' => 999999,
            'priority' => 0.8,
            'changefreq' => 'weekly',
            'is_approved' => true,
            'is_active' => true,
        ]);

        $this->artisan('sitemap:auto')->assertSuccessful();

        $this->assertFalse($orphelin->fresh()->is_active);
        $this->assertStringNotContainsString('article-supprime', File::get(public_path('sitemap.xml')));
    }

    public function test_les_pages_statiques_sont_dans_le_sitemap(): void
    {
        $this->artisan('sitemap:auto')->assertSuccessful();

        $xml = File::get(public_path('sitemap.xml'));

        $this->assertStringContainsString('<loc>' . config('app.url') . '/fiches</loc>', $xml);
    }

    public function test_une_url_ajoutee_manuellement_n_est_pas_modifiee(): void
    {
        $manuelle = SitemapUrl::create([
            'url' => config('app.url') . '/page-speciale',
            'type' => 'manual',
            'priority' => 0.5,
            'changefreq' => 'monthly',
            'is_approved' => false,
            'is_active' => true,
        ]);

        $this->artisan('sitemap:auto')->assertSuccessful();

        $this->assertFalse($manuelle->fresh()->is_approved);
        $this->assertTrue($manuelle->fresh()->is_active);
    }
}
