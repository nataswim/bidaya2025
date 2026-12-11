<?php

namespace App\Console\Commands;

use App\Models\ShopCategory;
use App\Models\ShopSubcategory;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Boutique : import des catégories et sous-catégories de départ (database/data/boutique-categories.json).
 * Sans risque : n'ajoute que ce qui manque. Une catégorie ou sous-catégorie déjà créée (même nom, ou un des
 * « aliases », sans tenir compte des accents ni des majuscules) est gardée telle quelle : ni renommée, ni
 * modifiée, ni supprimée. Peut être relancée.
 */
class ImportShopCategories extends Command
{
    protected $signature = 'shop:import-categories
        {--file= : Fichier JSON (par défaut database/data/boutique-categories.json)}
        {--dry-run : Affiche ce qui serait ajouté, sans rien enregistrer}';

    protected $description = 'Importe les catégories et sous-catégories de départ de la boutique (ajout seulement)';

    public function handle(): int
    {
        $file = $this->option('file') ?: database_path('data/boutique-categories.json');
        $data = is_file($file) ? json_decode(file_get_contents($file), true) : null;

        if (! is_array($data['categories'] ?? null)) {
            $this->error("Fichier introuvable ou invalide : {$file}");

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $added = ['categories' => 0, 'subcategories' => 0];
        $rows = [];

        foreach ($data['categories'] as $c => $cat) {
            $category = $this->findExisting(ShopCategory::query()->get(), $cat);
            $isNew = ! $category;

            if ($isNew) {
                $added['categories']++;
                $rows[] = ['+ catégorie', $cat['name']];
                if (! $dry) {
                    $category = ShopCategory::create([
                        'name' => $cat['name'],
                        'slug' => $this->uniqueSlug($cat['name'], ShopCategory::query()),
                        'description' => $cat['description'] ?? null,
                        'sort_order' => $c + 1,
                        'is_active' => true,
                    ]);
                }
            } else {
                $rows[] = ['= catégorie', $category->name . ' (déjà présente)'];
            }

            foreach ($cat['subcategories'] ?? [] as $s => $sub) {
                $existing = $category ? $this->findExisting($category->subcategories()->get(), $sub) : null;
                if ($existing) {
                    $rows[] = ['  = sous-catégorie', $existing->name . ' (déjà présente)'];
                    continue;
                }

                $added['subcategories']++;
                $rows[] = ['  + sous-catégorie', $sub['name']];
                if (! $dry) {
                    ShopSubcategory::create([
                        'shop_category_id' => $category->id,
                        'name' => $sub['name'],
                        'slug' => $this->uniqueSlug($sub['name'], ShopSubcategory::where('shop_category_id', $category->id)),
                        'description' => $sub['description'] ?? null,
                        'sort_order' => $s + 1,
                        'is_active' => true,
                    ]);
                }
            }
        }

        $this->table(['Action', 'Nom'], $rows);
        $this->info(($dry ? 'Simulation (rien n\'est enregistré) : ' : 'Terminé : ')
            . "{$added['categories']} catégorie(s) et {$added['subcategories']} sous-catégorie(s) ajoutée(s).");
        $this->line('Les catégories sans produit publié restent masquées sur le site jusqu\'à l\'ajout de produits.');

        return self::SUCCESS;
    }

    /** Élément déjà présent : même nom ou un des alias (comparaison sans accents ni majuscules) */
    private function findExisting($items, array $entry)
    {
        $wanted = collect([$entry['name']])->merge($entry['aliases'] ?? [])->map(fn ($n) => Str::slug($n))->all();

        return $items->first(fn ($item) => in_array(Str::slug($item->name), $wanted, true) || in_array($item->slug, $wanted, true));
    }

    private function uniqueSlug(string $name, $query): string
    {
        $base = Str::slug($name);
        $slug = $base;
        for ($i = 2; (clone $query)->where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
