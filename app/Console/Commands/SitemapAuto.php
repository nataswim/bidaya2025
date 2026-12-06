<?php

namespace App\Console\Commands;

use App\Models\SitemapUrl;
use App\Services\SitemapService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SitemapAuto extends Command
{
    protected $signature = 'sitemap:auto';

    protected $description = 'Met à jour le sitemap automatiquement : découverte, approbation des contenus publics et génération du XML';

    public function handle(SitemapService $sitemapService): int
    {
        try {
            $stats = DB::transaction(function () use ($sitemapService) {
                // 1. Contenus dynamiques marqués inactifs : la découverte réactive ceux qui sont encore publics
                SitemapUrl::where('type', 'dynamic')->update(['is_active' => false]);

                // 2. Découverte des contenus publics (articles, fiches, exercices…)
                $stats = $sitemapService->discoverUrls();

                // 3. Approbation automatique des contenus publics trouvés (les URLs manuelles ne sont pas touchées)
                $stats['approved'] = SitemapUrl::where('type', 'dynamic')
                    ->where('is_active', true)
                    ->where('is_approved', false)
                    ->update(['is_approved' => true]);

                $stats['inactive'] = SitemapUrl::where('type', 'dynamic')->where('is_active', false)->count();

                return $stats;
            });

            // 4. Écriture de public/sitemap.xml
            $result = $sitemapService->generateXml();

            $this->info("Sitemap mis à jour : {$result['urls_count']} URL(s), {$stats['inactive']} contenu(s) retiré(s).");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('sitemap:auto : ' . $e->getMessage());
            $this->error('Échec de la mise à jour du sitemap : ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
