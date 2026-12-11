<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopCategory;
use App\Models\ShopSubcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin → Boutique → Sous-catégories (réservé aux administrateurs)
 */
class ShopSubcategoryController extends Controller
{
    private function checkAdminAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Accès réservé aux administrateurs');
    }

    public function index(Request $request): View
    {
        $this->checkAdminAccess();

        $categories = ShopCategory::ordered()->get(['id', 'name']);
        $categoryId = $request->integer('category') ?: null;

        $subcategories = ShopSubcategory::with('category')->withCount('products')
            ->when($categoryId, fn ($q) => $q->where('shop_category_id', $categoryId))
            ->join('shop_categories', 'shop_categories.id', '=', 'shop_subcategories.shop_category_id')
            ->orderBy('shop_categories.sort_order')->orderBy('shop_categories.name')
            ->orderBy('shop_subcategories.sort_order')->orderBy('shop_subcategories.name')
            ->select('shop_subcategories.*')
            ->get();

        return view('admin.shop.subcategories.index', compact('subcategories', 'categories', 'categoryId'));
    }

    public function create(Request $request): View
    {
        $this->checkAdminAccess();

        return view('admin.shop.subcategories.form', [
            'subcategory' => new ShopSubcategory(['is_active' => true, 'shop_category_id' => $request->integer('category') ?: null]),
            'categories' => ShopCategory::ordered()->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdminAccess();

        ShopSubcategory::create($this->validated($request));

        return redirect()->route('admin.shop-subcategories.index')->with('success', 'Sous-catégorie créée.');
    }

    public function edit(ShopSubcategory $shopSubcategory): View
    {
        $this->checkAdminAccess();

        return view('admin.shop.subcategories.form', [
            'subcategory' => $shopSubcategory,
            'categories' => ShopCategory::ordered()->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, ShopSubcategory $shopSubcategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $shopSubcategory->update($this->validated($request, $shopSubcategory));

        return redirect()->route('admin.shop-subcategories.index')->with('success', 'Sous-catégorie modifiée.');
    }

    public function destroy(ShopSubcategory $shopSubcategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $shopSubcategory->delete(); // ses produits restent dans la catégorie, sans sous-catégorie

        return redirect()->route('admin.shop-subcategories.index')->with('success', 'Sous-catégorie supprimée. Ses produits restent dans la catégorie.');
    }

    private function validated(Request $request, ?ShopSubcategory $subcategory = null): array
    {
        $data = $request->validate([
            'shop_category_id' => ['required', 'integer', 'exists:shop_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [], ['shop_category_id' => 'catégorie', 'name' => 'nom']);

        // Adresse unique dans la catégorie
        $base = Str::slug($data['name']) ?: 'sous-categorie';
        $slug = $base;
        for ($i = 2; ShopSubcategory::where('shop_category_id', $data['shop_category_id'])->where('slug', $slug)
            ->when($subcategory, fn ($q) => $q->whereKeyNot($subcategory->id))->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        $data['slug'] = $slug;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
