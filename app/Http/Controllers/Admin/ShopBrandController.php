<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiOptimizerException;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\ShopBrand;
use App\Models\ShopCategory;
use App\Services\ShopBrandOptimizer;
use Illuminate\Http\JsonResponse;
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

    /** Formats d'image acceptés pour un logo (envoi ou Médiathèque) */
    private const LOGO_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Taille maximale d'une image de la Médiathèque utilisée comme logo (octets) */
    private const MEDIA_MAX_SIZE = 2 * 1024 * 1024;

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

        return view('admin.shop.brands.form', ['brand' => new ShopBrand(['is_active' => true]), 'aiConfigured' => app(ShopBrandOptimizer::class)->isConfigured()]);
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

        return view('admin.shop.brands.form', ['brand' => $shopBrand->loadCount('products'), 'aiConfigured' => app(ShopBrandOptimizer::class)->isConfigured()]);
    }

    /**
     * Fenêtre « Choisir dans la Médiathèque » : images JPG / PNG / WebP, recherche par nom, 24 par page
     */
    public function media(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $search = trim((string) $request->input('search'));
        $page = Media::whereIn('mime_type', self::LOGO_MIMES)
            ->where('size', '<=', self::MEDIA_MAX_SIZE)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('original_name', 'like', "%{$search}%")))
            ->latest()->paginate(24)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (Media $media) => [
                'id' => $media->id,
                'name' => $media->name,
                'url' => url('storage/' . $media->path),
            ])->values(),
            'next_page_url' => $page->nextPageUrl(),
        ]);
    }

    /**
     * Boutons « Optimiser avec l'IA » : description, guide ou FAQ, à partir du formulaire et des produits de la marque (rien n'est enregistré)
     */
    public function optimize(Request $request, ShopBrandOptimizer $optimizer): JsonResponse
    {
        $this->checkAdminAccess();

        $data = $request->validate([
            'field' => ['required', Rule::in(array_keys(ShopBrandOptimizer::FIELDS))],
            'brand_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'website_url' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'guide' => ['nullable', 'string', 'max:20000'],
            'faq' => ['nullable', 'array', 'max:10'],
            'faq.*.q' => ['nullable', 'string', 'max:255'],
            'faq.*.a' => ['nullable', 'string', 'max:2000'],
        ], [], ['name' => 'nom']);

        // Produits et catégories de la marque dans la boutique (fiche enregistrée, ou même nom pour une nouvelle marque)
        $brand = ShopBrand::find($data['brand_id'] ?? 0) ?? ShopBrand::where('slug', Str::slug($data['name']))->first();
        $products = $brand ? $brand->products()->with('category')->ordered()->limit(40)->get() : collect();

        $facts = [
            'name' => $data['name'],
            'website_url' => $data['website_url'] ?? null,
            'description' => $data['description'] ?? null,
            'guide' => $data['guide'] ?? null,
            'faq' => collect($data['faq'] ?? [])->filter(fn ($i) => filled($i['q'] ?? null))->values()->all(),
            'products' => $products->pluck('title')->all(),
            'categories' => $products->pluck('category.name')->filter()->countBy()->map(fn ($n, $name) => "{$name} ({$n})")->values()->all(),
        ];

        try {
            $proposal = $optimizer->propose($data['field'], $facts);
        } catch (AiOptimizerException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['field' => $data['field'], 'proposal' => $proposal]);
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
            'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereIn('mime_type', self::LOGO_MIMES)],
            'guide' => ['nullable', 'string', 'max:20000'],
            'faq' => ['nullable', 'array', 'max:10'],
            'faq.*.q' => ['nullable', 'string', 'max:255'],
            'faq.*.a' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'amazon_url.regex' => 'Collez l\'adresse de la boutique de la marque sur Amazon (https://www.amazon.fr/stores/…).',
            'logo.max' => 'Le logo ne doit pas dépasser 1 Mo.',
            'media_id.exists' => 'Cette image de la Médiathèque n\'est pas utilisable (JPG, PNG ou WebP seulement).',
        ], ['name' => 'nom', 'slug' => 'adresse (slug)', 'website_url' => 'site officiel', 'amazon_url' => 'boutique Amazon']);

        $data['slug'] = ($data['slug'] ?? null) ?: ($brand?->slug ?: $this->uniqueSlug($data['name']));
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $faq = collect($data['faq'] ?? [])
            ->map(fn ($item) => ['q' => trim((string) ($item['q'] ?? '')), 'a' => trim((string) ($item['a'] ?? ''))])
            ->filter(fn ($item) => $item['q'] !== '' && $item['a'] !== '')
            ->values()->all();
        $data['faq'] = $faq ?: null;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        unset($data['logo'], $data['media_id']);

        return $data;
    }

    /** Logo : envoi, image de la Médiathèque (copiée), remplacement ou suppression */
    private function saveLogo(Request $request, ShopBrand $brand): void
    {
        $old = $brand->logo_path;

        if ($request->hasFile('logo')) {
            $brand->update(['logo_path' => $request->file('logo')->store(self::LOGO_DIR, 'public')]);
        } elseif ($request->filled('media_id')) {
            // Copie dans le dossier des logos : supprimer ou remplacer le logo ne touche jamais la Médiathèque
            $media = Media::findOrFail($request->integer('media_id'));
            $disk = Storage::disk('public');
            if ($disk->exists($media->path)) {
                $copy = self::LOGO_DIR . '/' . $brand->slug . '-' . Str::random(8) . '.' . (pathinfo($media->path, PATHINFO_EXTENSION) ?: 'png');
                $disk->copy($media->path, $copy);
                $brand->update(['logo_path' => $copy]);
            }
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
