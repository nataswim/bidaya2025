<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopBrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Boutique → Marques (réservé aux administrateurs) : logo, description, liens, guide, FAQ
 */
class ShopBrandController extends Controller
{
    /** Dossier des logos (disque public) */
    private const LOGO_DIR = 'boutique/marques';

    private function checkAdminAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Accès réservé aux administrateurs');
    }

    public function index(Request $request): View
    {
        $this->checkAdminAccess();

        $search = trim((string) $request->input('search'));
        $brands = ShopBrand::withCount(['products', 'products as published_count' => fn ($q) => $q->where('status', 'published')])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.shop.brands.index', compact('brands', 'search'));
    }

    public function create(): View
    {
        $this->checkAdminAccess();

        return view('admin.shop.brands.form', ['brand' => new ShopBrand(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdminAccess();

        $brand = ShopBrand::create($this->validated($request));
        $this->saveLogo($request, $brand);

        return redirect()->route('admin.shop-brands.edit', $brand)->with('success', 'Marque créée.');
    }

    public function edit(ShopBrand $shopBrand): View
    {
        $this->checkAdminAccess();

        return view('admin.shop.brands.form', ['brand' => $shopBrand->loadCount('products')]);
    }

    public function update(Request $request, ShopBrand $shopBrand): RedirectResponse
    {
        $this->checkAdminAccess();

        $data = $this->validated($request, $shopBrand);
        $shopBrand->update($data);
        // Nom affiché sur les produits de la marque, mis à jour avec la fiche
        $shopBrand->products()->update(['brand' => $shopBrand->name]);
        $this->saveLogo($request, $shopBrand);

        return redirect()->route('admin.shop-brands.edit', $shopBrand)->with('success', 'Marque modifiée.');
    }

    public function destroy(ShopBrand $shopBrand): RedirectResponse
    {
        $this->checkAdminAccess();

        if ($shopBrand->logo_path) {
            Storage::disk('public')->delete($shopBrand->logo_path);
        }
        $shopBrand->delete(); // les produits gardent le nom de la marque, sans lien vers une page

        return redirect()->route('admin.shop-brands.index')->with('success', 'Marque supprimée. Ses produits gardent le nom de la marque.');
    }

    private function validated(Request $request, ?ShopBrand $brand = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('shop_brands', 'slug')->ignore($brand)],
            'description' => ['nullable', 'string', 'max:5000'],
            'website_url' => ['nullable', 'url:https,http', 'max:500'],
            'amazon_url' => ['nullable', 'url:https', 'max:500', 'regex:~^https://([a-z0-9-]+\.)*amazon\.[a-z.]+/~i'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'guide' => ['nullable', 'string', 'max:20000'],
            'faq' => ['nullable', 'array', 'max:10'],
            'faq.*.q' => ['nullable', 'string', 'max:255'],
            'faq.*.a' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'amazon_url.regex' => 'Collez l\'adresse de la boutique de la marque sur Amazon (https://www.amazon.fr/stores/…).',
            'logo.max' => 'Le logo ne doit pas dépasser 1 Mo.',
        ], ['name' => 'nom', 'slug' => 'adresse (slug)', 'website_url' => 'site officiel', 'amazon_url' => 'boutique Amazon']);

        $data['slug'] = ($data['slug'] ?? null) ?: ($brand?->slug ?: $this->uniqueSlug($data['name']));
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $faq = collect($data['faq'] ?? [])
            ->map(fn ($item) => ['q' => trim((string) ($item['q'] ?? '')), 'a' => trim((string) ($item['a'] ?? ''))])
            ->filter(fn ($item) => $item['q'] !== '' && $item['a'] !== '')
            ->values()->all();
        $data['faq'] = $faq ?: null;
        $data['is_active'] = $request->boolean('is_active');
        unset($data['logo']);

        return $data;
    }

    /** Logo : envoi, remplacement ou suppression */
    private function saveLogo(Request $request, ShopBrand $brand): void
    {
        $old = $brand->logo_path;

        if ($request->hasFile('logo')) {
            $brand->update(['logo_path' => $request->file('logo')->store(self::LOGO_DIR, 'public')]);
        } elseif ($request->boolean('remove_logo')) {
            $brand->update(['logo_path' => null]);
        }

        if ($old && $old !== $brand->logo_path) {
            Storage::disk('public')->delete($old);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'marque';
        $slug = $base;
        for ($i = 2; ShopBrand::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
