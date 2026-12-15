<?php

namespace App\Http\Controllers;

use App\Models\ShopBrand;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\ShopSubcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('public.shop.index', ['categories' => $categories, 'featuredBrands' => $this->featuredBrands()]);
    }

    public function category(ShopCategory $category): View
    {
        abort_unless($category->is_active, 404);

        return view('public.shop.category', [
            'category' => $category,
            'subcategory' => null,
            'subcategories' => $this->subcategories($category),
            'products' => $category->products()->visible()->with('brandPage')->ordered()->paginate(24),
        ]);
    }

    public function subcategory(ShopCategory $category, ShopSubcategory $subcategory): View
    {
        abort_unless($category->is_active && $subcategory->is_active, 404);

        return view('public.shop.category', [
            'category' => $category,
            'subcategory' => $subcategory,
            'subcategories' => $this->subcategories($category),
            'products' => $subcategory->products()->visible()->with('brandPage')->ordered()->paginate(24),
        ]);
    }

    public function show(ShopProduct $product): View
    {
        abort_unless($product->isPublished() && $product->category?->is_active, 404);

        $product->load(['category', 'subcategory', 'brandPage']);

        // Bandeau « À la une » : produits mis en avant (sauf celui-ci)
        $featured = ShopProduct::visible()->where('is_featured', true)->whereKeyNot($product->id)
            ->with('brandPage')->ordered()->limit(8)->get();

        return view('public.shop.show', compact('product', 'featured'));
    }

    /** Toutes les marques qui ont au moins un produit publié */
    public function brands(): View
    {
        $brands = ShopBrand::active()
            ->withCount(['products' => fn ($q) => $q->visible()])
            ->orderBy('name')->get()
            ->filter(fn ($brand) => $brand->products_count > 0)->values();

        return view('public.shop.brands', ['brands' => $brands, 'featuredBrands' => $this->featuredBrands()]);
    }

    /** Page d'une marque : logo, description, liens, produits (filtrables par catégorie), guide et FAQ */
    public function brand(Request $request, ShopBrand $brand): View
    {
        abort_unless($brand->is_active, 404);

        // Catégories de la boutique où la marque a des produits publiés, avec leur nombre
        $categories = ShopCategory::active()->ordered()
            ->withCount(['products' => fn ($q) => $q->visible()->where('shop_brand_id', $brand->id)])
            ->get()->filter(fn ($category) => $category->products_count > 0)->values();

        // ?categorie=slug : seulement les produits de cette catégorie (slug inconnu = tous les produits)
        $current = $categories->firstWhere('slug', (string) $request->query('categorie'));

        return view('public.shop.brand', [
            'brand' => $brand,
            'categories' => $categories,
            'current' => $current,
            'products' => $brand->products()->visible()
                ->when($current, fn ($q) => $q->where('shop_category_id', $current->id))
                ->with('brandPage')->ordered()->paginate(24)->withQueryString(),
        ]);
    }

    /** Marques « à la une » choisies dans l'admin, actives et avec au moins un produit publié */
    private function featuredBrands()
    {
        return ShopBrand::active()->where('is_featured', true)
            ->whereHas('products', fn ($q) => $q->visible())
            ->ordered()->limit(12)->get();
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
