<?php

namespace App\Console\Commands;

use App\Models\ShopBrand;
use App\Models\ShopProduct;
use Illuminate\Console\Command;

/**
 * Boutique : crée les fiches marques à partir du texte « marque » des produits et relie les produits.
 * Sans risque : n'ajoute que ce qui manque, ne modifie aucune fiche marque existante. Peut être relancée.
 */
class SyncShopBrands extends Command
{
    protected $signature = 'shop:sync-brands {--dry-run : Affiche ce qui serait fait, sans rien enregistrer}';

    protected $description = 'Crée les marques à partir des produits existants et relie chaque produit à sa marque (ajout seulement)';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $before = ShopBrand::count();
        $linked = 0;
        $names = [];

        ShopProduct::whereNull('shop_brand_id')->whereNotNull('brand')->where('brand', '!=', '')
            ->orderBy('id')->each(function (ShopProduct $product) use ($dry, &$linked, &$names) {
                $names[$product->brand] = true;
                $linked++;
                if (! $dry && ($brand = ShopBrand::resolve($product->brand))) {
                    $product->forceFill(['shop_brand_id' => $brand->id])->save();
                }
            });

        $created = $dry ? null : ShopBrand::count() - $before;
        $this->info(($dry ? 'Simulation : ' : 'Terminé : ')
            . "{$linked} produit(s) " . ($dry ? 'à relier' : 'relié(s)') . ' à leur marque'
            . ($dry ? ' (' . count($names) . ' nom(s) de marque différent(s))' : ", {$created} marque(s) créée(s)") . '.');

        return self::SUCCESS;
    }
}
