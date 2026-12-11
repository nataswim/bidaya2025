<?php

namespace App\Http\Controllers;

use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\ShopSubcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Boutique vitrine (pages publiques) : produits Amazon en affiliation, sans prix affiché.
 * Les boutons « Voir le prix » et « Détails » passent par go() (compteur de clics) vers le lien Amazon avec le tag du site.
 */
class ShopController extends Controller
{
    public function index(): View
    {
        $categories = ShopCategory::active()->ordered()
            ->with(['subcategories' => fn ($q) => $q->active()->withCount(['products' => fn ($p) => $p->visible()])])
            ->withCount(['products' => fn ($q) => $q->visible()])
            ->get()
            // Catégories sans produit publié : masquées jusqu'à l'ajout de produits
            ->filter(fn ($category) => $category->products_count > 0)
            ->values();

        return view('public.shop.index', compact('categories'));
    }

    public function category(ShopCategory $category): View
    {
        abort_unless($category->is_active, 404);

        return view('public.shop.category', [
            'category' => $category,
            'subcategory' => null,
            'subcategories' => $this->subcategories($category),
            'products' => $category->products()->visible()->ordered()->paginate(24),
        ]);
    }

    public function subcategory(ShopCategory $category, ShopSubcategory $subcategory): View
    {
        abort_unless($category->is_active && $subcategory->is_active, 404);

        return view('public.shop.category', [
            'category' => $category,
            'subcategory' => $subcategory,
            'subcategories' => $this->subcategories($category),
            'products' => $subcategory->products()->visible()->ordered()->paginate(24),
        ]);
    }

    public function show(ShopProduct $product): View
    {
        abort_unless($product->isPublished() && $product->category?->is_active, 404);

        $product->load(['category', 'subcategory']);

        return view('public.shop.show', compact('product'));
    }

    /** Clic vers Amazon : compteur +1 puis redirection vers le lien d'affiliation (jamais vers une autre adresse) */
    public function go(ShopProduct $product): RedirectResponse
    {
        abort_unless($product->isPublished(), 404);

        $product->increment('clicks');

        return redirect()->away($product->affiliate_url);
    }

    private function subcategories(ShopCategory $category)
    {
        return $category->subcategories()->active()
            ->withCount(['products' => fn ($q) => $q->visible()])
            ->get()->filter(fn ($s) => $s->products_count > 0)->values();
    }
}
