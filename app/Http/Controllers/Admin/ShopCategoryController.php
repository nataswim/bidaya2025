<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Boutique → Catégories (réservé aux administrateurs)
 */
class ShopCategoryController extends Controller
{
    private function checkAdminAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Accès réservé aux administrateurs');
    }

    public function index(): View
    {
        $this->checkAdminAccess();

        $categories = ShopCategory::ordered()->withCount(['subcategories', 'products'])->get();

        return view('admin.shop.categories.index', compact('categories'));
    }

    public function create(): View
    {
        $this->checkAdminAccess();

        return view('admin.shop.categories.form', ['category' => new ShopCategory(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdminAccess();

        ShopCategory::create($this->validated($request));

        return redirect()->route('admin.shop-categories.index')->with('success', 'Catégorie créée.');
    }

    public function edit(ShopCategory $shopCategory): View
    {
        $this->checkAdminAccess();

        return view('admin.shop.categories.form', ['category' => $shopCategory]);
    }

    public function update(Request $request, ShopCategory $shopCategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $shopCategory->update($this->validated($request, $shopCategory));

        return redirect()->route('admin.shop-categories.index')->with('success', 'Catégorie modifiée.');
    }

    public function destroy(ShopCategory $shopCategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $shopCategory->delete(); // supprime ses sous-catégories ; ses produits restent, sans catégorie (masqués sur le site)

        return redirect()->route('admin.shop-categories.index')->with('success', 'Catégorie supprimée. Ses produits sont conservés sans catégorie (non affichés) : rangez-les dans une autre catégorie.');
    }

    private function validated(Request $request, ?ShopCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'alpha_dash', Rule::unique('shop_categories', 'slug')->ignore($category)],
            'description' => ['nullable', 'string', 'max:300'],
            'guide' => ['nullable', 'string', 'max:20000'],
            'faq' => ['nullable', 'array', 'max:10'],
            'faq.*.q' => ['nullable', 'string', 'max:255'],
            'faq.*.a' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [], ['name' => 'nom', 'slug' => 'adresse (slug)']);

        $data['slug'] = ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name'], $category);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        // FAQ : seulement les questions qui ont une réponse
        $faq = collect($data['faq'] ?? [])
            ->map(fn ($item) => ['q' => trim((string) ($item['q'] ?? '')), 'a' => trim((string) ($item['a'] ?? ''))])
            ->filter(fn ($item) => $item['q'] !== '' && $item['a'] !== '')
            ->values()->all();
        $data['faq'] = $faq ?: null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function uniqueSlug(string $name, ?ShopCategory $category): string
    {
        $base = Str::slug($name) ?: 'categorie';
        $slug = $base;
        for ($i = 2; ShopCategory::where('slug', $slug)->when($category, fn ($q) => $q->whereKeyNot($category->id))->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
