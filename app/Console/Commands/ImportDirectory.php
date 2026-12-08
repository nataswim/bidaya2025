<?php

namespace App\Console\Commands;

use App\Models\DirectoryCategory;
use App\Models\DirectoryLink;
use App\Models\DirectorySubcategory;
use App\Services\DirectoryIconService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Import du contenu de départ de l'annuaire (database/data/annuaire.json).
 * Sans risque : n'ajoute que ce qui manque (catégorie / sous-catégorie par nom, lien par titre
 * dans sa sous-catégorie) ; ne modifie ni ne supprime rien d'existant. Peut être relancé.
 */
class ImportDirectory extends Command
{
    protected $signature = 'directory:import
        {--file= : Fichier JSON (par défaut database/data/annuaire.json)}
        {--icons : Récupérer l\'icône des liens qui n\'en ont pas encore (≈ 2 à 6 s par lien)}';

    protected $description = 'Importe les catégories, sous-catégories et liens de départ de l\'annuaire (ajout seulement)';

    public function handle(DirectoryIconService $icons): int
    {
        $file = $this->option('file') ?: database_path('data/annuaire.json');
        $data = is_file($file) ? json_decode(file_get_contents($file), true) : null;

        if (! is_array($data['categories'] ?? null)) {
            $this->error("Fichier introuvable ou invalide : {$file}");

            return self::FAILURE;
        }

        $added = ['categories' => 0, 'subcategories' => 0, 'links' => 0, 'icons' => 0];

        foreach ($data['categories'] as $c => $cat) {
            $category = DirectoryCategory::where('name', $cat['name'])->first();
            if (! $category) {
                $category = DirectoryCategory::create([
                    'name' => $cat['name'],
                    'slug' => $this->uniqueSlug($cat['name']),
                    'description' => $cat['description'] ?? null,
                    'sort_order' => $c + 1,
                    'is_active' => true,
                ]);
                $added['categories']++;
            }

            foreach ($cat['subcategories'] ?? [] as $s => $sub) {
                $subcategory = $category->subcategories()->where('name', $sub['name'])->first();
                if (! $subcategory) {
                    $subcategory = DirectorySubcategory::create([
                        'directory_category_id' => $category->id,
                        'name' => $sub['name'],
                        'slug' => Str::slug($sub['name']) . ($category->subcategories()->where('slug', Str::slug($sub['name']))->exists() ? '-' . ($s + 1) : ''),
                        'sort_order' => $s + 1,
                        'is_active' => true,
                    ]);
                    $added['subcategories']++;
                }

                foreach ($sub['links'] ?? [] as $l => $item) {
                    if ($subcategory->links()->where('title', $item['title'])->exists()) {
                        continue;
                    }

                    DirectoryLink::create([
                        'directory_subcategory_id' => $subcategory->id,
                        'title' => Str::limit($item['title'], 150, ''),
                        'url' => $item['url'],
                        'description' => isset($item['description']) ? Str::limit($item['description'], 300, '…') : null,
                        'stars' => $item['stars'] ?? 3,       // note par défaut, à ajuster dans l'admin
                        'status' => DirectoryLink::PUBLISHED,
                        'sort_order' => $l + 1,
                    ]);
                    $added['links']++;
                }
            }
        }

        // Icônes : pour tous les liens qui n'en ont pas encore (relancer la commande pour réessayer)
        if ($this->option('icons')) {
            $missing = DirectoryLink::whereNull('icon_path')->get();
            $bar = $this->output->createProgressBar($missing->count());
            foreach ($missing as $link) {
                if ($icons->fetch($link)) {
                    $added['icons']++;
                }
                $bar->advance();
            }
            $bar->finish();
            $this->newLine();
        }

        $this->info(sprintf(
            'Annuaire : %d catégorie(s), %d sous-catégorie(s), %d lien(s) ajoutés%s.',
            $added['categories'], $added['subcategories'], $added['links'],
            $this->option('icons') ? ", {$added['icons']} icône(s) récupérée(s)" : ''
        ));

        return self::SUCCESS;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'categorie';
        $slug = $base;
        for ($i = 2; DirectoryCategory::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
