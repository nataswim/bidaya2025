<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiOptimizerException;
use App\Exceptions\AmazonApiException;
use App\Http\Controllers\Controller;
use App\Models\ShopBrand;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\ShopSubcategory;
use App\Services\AmazonCreatorsService;
use App\Services\ShopProductOptimizer;
use App\Support\AmazonLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin → Boutique → Produits (réservé aux administrateurs) :
 * import par lien Amazon, recherche Amazon avec ajout multiple, modification, photo personnelle
 */
class ShopProductController extends Controller
{
    /** Dossier des photos personnelles (disque public) */
    private const PHOTO_DIR = 'boutique';

    private function checkAdminAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Accès réservé aux administrateurs');
    }

    public function index(Request $request): View
    {
        $this->checkAdminAccess();

        $search = trim((string) $request->input('search'));
        $categoryId = $request->integer('category') ?: null;
        $status = in_array($request->input('status'), ['published', 'draft', 'none'], true) ? $request->input('status') : null;
        $sort = $request->input('sort') === 'clicks' ? 'clicks' : 'recent';

        $products = ShopProduct::with(['category', 'subcategory'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                ->orWhere('brand', 'like', "%{$search}%")->orWhere('asin', 'like', "%{$search}%")))
            ->when($categoryId, fn ($q) => $q->where('shop_category_id', $categoryId))
            ->when($status === 'published' || $status === 'draft', fn ($q) => $q->where('status', $status))
            ->when($status === 'none', fn ($q) => $q->whereNull('shop_category_id'))
            ->when($sort === 'clicks', fn ($q) => $q->orderByDesc('clicks'), fn ($q) => $q->latest())
            ->paginate(20)->withQueryString();

        return view('admin.shop.products.index', [
            'products' => $products,
            'categories' => ShopCategory::ordered()->get(['id', 'name']),
            'search' => $search,
            'categoryId' => $categoryId,
            'status' => $status,
            'sort' => $sort,
            'totalClicks' => (int) ShopProduct::sum('clicks'),
            'publishedCount' => ShopProduct::where('status', 'published')->count(),
            'draftCount' => ShopProduct::where('status', 'draft')->count(),
        ]);
    }

    /**
     * Nouveau produit. Avec ?source= (lien ou code Amazon) : lecture du code produit, puis import depuis Amazon
     * (titre, marque, points clés, image principale) pour pré-remplir le formulaire.
     */
    public function create(Request $request, AmazonCreatorsService $amazon): View|RedirectResponse
    {
        $this->checkAdminAccess();

        $product = new ShopProduct(['status' => 'draft', 'sort_order' => 0]);
        $source = trim((string) $request->input('source'));

        if ($source !== '') {
            $asin = AmazonLink::extractAsin($source);
            if (! $asin) {
                return redirect()->route('admin.shop-products.create')->withInput()
                    ->with('error', 'Code produit Amazon introuvable dans ce lien. Collez un lien de fiche produit amazon.fr ou un code à 10 caractères (ex. B0B8YRG733).');
            }

            if ($existing = ShopProduct::where('asin', $asin)->first()) {
                return redirect()->route('admin.shop-products.edit', $existing)->with('success', "Ce produit ({$asin}) est déjà dans la boutique.");
            }

            $product->asin = $asin;
            try {
                $data = $amazon->getItem($asin);
                if ($data) {
                    $product->fill($this->fromAmazon($data));
                    session()->now('success', 'Produit importé depuis Amazon : adaptez le titre et la description, choisissez la catégorie, puis enregistrez.');
                } else {
                    session()->now('error', "Amazon ne renvoie pas ce produit ({$asin}). Vous pouvez le remplir à la main.");
                }
            } catch (AmazonApiException $e) {
                session()->now('error', $e->getMessage() . ' Vous pouvez remplir le produit à la main.');
            }
        }

        return view('admin.shop.products.form', $this->formData($product));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdminAccess();

        $data = $this->validated($request);
        $product = ShopProduct::create($data + ['imported_at' => $request->filled('imported') ? now() : null]);
        $this->savePhoto($request, $product);

        return redirect()->route('admin.shop-products.edit', $product)->with('success', 'Produit enregistré.');
    }

    public function edit(ShopProduct $shopProduct): View
    {
        $this->checkAdminAccess();

        return view('admin.shop.products.form', $this->formData($shopProduct));
    }

    public function update(Request $request, ShopProduct $shopProduct): RedirectResponse
    {
        $this->checkAdminAccess();

        $shopProduct->update($this->validated($request, $shopProduct));
        $this->savePhoto($request, $shopProduct);

        return redirect()->route('admin.shop-products.edit', $shopProduct)->with('success', 'Produit modifié.');
    }

    public function destroy(ShopProduct $shopProduct): RedirectResponse
    {
        $this->checkAdminAccess();

        if ($shopProduct->image_path) {
            Storage::disk('public')->delete($shopProduct->image_path);
        }
        $shopProduct->delete();

        return redirect()->route('admin.shop-products.index')->with('success', 'Produit supprimé.');
    }

    /**
     * Actualiser depuis Amazon (à la demande) : image principale ; avec texts=1, aussi titre, marque et points clés
     * (la description et la photo personnelle ne changent jamais)
     */
    public function refresh(Request $request, ShopProduct $shopProduct, AmazonCreatorsService $amazon): RedirectResponse
    {
        $this->checkAdminAccess();

        try {
            $data = $amazon->getItem($shopProduct->asin);
        } catch (AmazonApiException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! $data) {
            return back()->with('error', "Amazon ne renvoie plus ce produit ({$shopProduct->asin}).");
        }

        $updates = ['image_url' => $data['image'] ?: $shopProduct->image_url, 'imported_at' => now()];
        if ($request->boolean('texts')) {
            $brand = ShopBrand::resolve($data['brand'] ?? null);
            $updates += array_filter([
                'title' => Str::limit($data['title'], 250, ''),
                'brand' => $brand?->name,
                'shop_brand_id' => $brand?->id,
                'features' => $data['features'] ?: null,
            ]);
        }
        $shopProduct->update($updates);

        return back()->with('success', $request->boolean('texts')
            ? 'Image, titre, marque et points clés actualisés depuis Amazon.'
            : 'Image actualisée depuis Amazon.');
    }

    /** Recherche Amazon par mots-clés (10 résultats par page, 10 pages au plus) */
    public function search(Request $request, AmazonCreatorsService $amazon): View
    {
        $this->checkAdminAccess();

        $keywords = trim((string) $request->input('q'));
        $page = max(1, min(10, $request->integer('page', 1)));
        $results = ['items' => [], 'total' => 0];
        $error = null;

        if (mb_strlen($keywords) >= 2) {
            try {
                $results = $amazon->search($keywords, $page);
            } catch (AmazonApiException $e) {
                $error = $e->getMessage();
            }
        }

        $existing = ShopProduct::whereIn('asin', array_column($results['items'], 'asin'))->get(['id', 'asin', 'slug'])->keyBy('asin');

        return view('admin.shop.products.search', [
            'keywords' => $keywords,
            'page' => $page,
            'results' => $results,
            'existing' => $existing,
            'error' => $error,
            'configured' => $amazon->isConfigured(),
            'categories' => ShopCategory::ordered()->with('subcategories:id,shop_category_id,name')->get(['id', 'name']),
        ]);
    }

    /** Ajoute à la boutique les produits cochés dans la recherche (brouillons, 10 au plus) */
    public function importSelection(Request $request, AmazonCreatorsService $amazon): RedirectResponse
    {
        $this->checkAdminAccess();

        $data = $request->validate([
            'asins' => ['required', 'array', 'min:1', 'max:10'],
            'asins.*' => ['string', 'regex:/^[A-Za-z0-9]{10}$/'],
            'shop_category_id' => ['nullable', 'integer', 'exists:shop_categories,id'],
            'shop_subcategory_id' => ['nullable', 'integer', 'exists:shop_subcategories,id'],
        ], ['asins.required' => 'Cochez au moins un produit.', 'asins.max' => '10 produits au plus à la fois.']);

        $subcategoryId = $this->subcategoryOf($data['shop_category_id'] ?? null, $data['shop_subcategory_id'] ?? null);
        $asins = array_diff(array_map('strtoupper', $data['asins']), ShopProduct::whereIn('asin', $data['asins'])->pluck('asin')->all());

        if ($asins === []) {
            return back()->with('error', 'Ces produits sont déjà dans la boutique.');
        }

        try {
            $items = $amazon->getItems($asins);
        } catch (AmazonApiException $e) {
            return back()->with('error', $e->getMessage());
        }

        foreach ($items as $item) {
            $brand = ShopBrand::resolve($item['brand'] ?? null);
            ShopProduct::create($this->fromAmazon($item) + [
                'shop_brand_id' => $brand?->id,
                'shop_category_id' => $data['shop_category_id'] ?? null,
                'shop_subcategory_id' => $subcategoryId,
                'status' => 'draft',
                'imported_at' => now(),
            ]);
        }

        return redirect()->route('admin.shop-products.index', ['status' => 'draft'])->with('success',
            count($items) . ' produit(s) ajouté(s) en brouillon : adaptez le titre et la description, puis publiez-les.');
    }

    /** Test des identifiants de la Creators API */
    public function testConnection(AmazonCreatorsService $amazon): RedirectResponse
    {
        $this->checkAdminAccess();

        try {
            $amazon->testConnection();
        } catch (AmazonApiException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Connexion à Amazon réussie (Creators API, ' . config('services.amazon.marketplace') . ', tag ' . config('services.amazon.tag') . ').');
    }

    /** Champs du produit à partir des données Amazon */
    private function fromAmazon(array $data): array
    {
        $title = Str::limit($data['title'] ?: $data['asin'], 250, '');

        return [
            'asin' => $data['asin'],
            'title' => $title,
            'slug' => $this->uniqueSlug($title),
            'brand' => $data['brand'] ? Str::limit($data['brand'], 120, '') : null,
            'features' => $data['features'] ?: null,
            'image_url' => $data['image'],
        ];
    }

    /**
     * Bouton « Optimiser avec l'IA » : proposition pour un champ, à partir du formulaire en cours (rien n'est enregistré)
     */
    public function optimize(Request $request, ShopProductOptimizer $optimizer): JsonResponse
    {
        $this->checkAdminAccess();

        $data = $request->validate([
            'field' => ['required', Rule::in(array_keys(ShopProductOptimizer::FIELDS))],
            'product_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'features' => ['nullable', 'string', 'max:5000'],
            'pros' => ['nullable', 'string', 'max:3000'],
            'cons' => ['nullable', 'string', 'max:3000'],
            'shop_category_id' => ['nullable', 'integer'],
            'shop_subcategory_id' => ['nullable', 'integer'],
        ], [], ['title' => 'titre']);

        $facts = $data + [
            'category' => ShopCategory::whereKey($data['shop_category_id'] ?? 0)->value('name'),
            'subcategory' => ShopSubcategory::whereKey($data['shop_subcategory_id'] ?? 0)->value('name'),
        ];
        foreach (['features', 'pros', 'cons'] as $key) {
            $facts[$key] = $this->lines($data[$key] ?? null, 15);
        }

        try {
            $proposal = $optimizer->propose($data['field'], $facts);
        } catch (AiOptimizerException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // Titre : adresse (slug) proposée à partir du nouveau titre, unique
        if (isset($proposal['title'])) {
            $product = ShopProduct::find($data['product_id'] ?? 0);
            $proposal['slug'] = $this->uniqueSlug($proposal['title'], $product);
        }

        return response()->json(['field' => $data['field'], 'proposal' => $proposal]);
    }

    private function formData(ShopProduct $product): array
    {
        return [
            'product' => $product,
            'categories' => ShopCategory::ordered()->with('subcategories:id,shop_category_id,name')->get(['id', 'name']),
            'brands' => ShopBrand::orderBy('name')->pluck('name'),
            'configured' => app(AmazonCreatorsService::class)->isConfigured(),
            'aiConfigured' => app(ShopProductOptimizer::class)->isConfigured(),
        ];
    }

    private function validated(Request $request, ?ShopProduct $product = null): array
    {
        $data = $request->validate([
            'asin' => ['required', 'string', 'regex:/^[A-Za-z0-9]{10}$/', Rule::unique('shop_products', 'asin')->ignore($product)],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:190', 'alpha_dash', Rule::unique('shop_products', 'slug')->ignore($product)],
            'brand' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'features' => ['nullable', 'string', 'max:5000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'pros' => ['nullable', 'string', 'max:3000'],
            'cons' => ['nullable', 'string', 'max:3000'],
            'image_url' => ['nullable', 'url:https', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'shop_category_id' => ['nullable', 'integer', 'exists:shop_categories,id'],
            'shop_subcategory_id' => ['nullable', 'integer', 'exists:shop_subcategories,id'],
            'status' => ['required', 'in:published,draft'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'asin.regex' => 'Le code produit Amazon (ASIN) fait 10 caractères, lettres et chiffres.',
            'asin.unique' => 'Ce produit est déjà dans la boutique.',
            'image_url.url' => 'L\'adresse de l\'image doit commencer par https://',
        ], ['asin' => 'code produit', 'title' => 'titre', 'brand' => 'marque', 'photo' => 'photo']);

        if ($data['status'] === 'published' && empty($data['shop_category_id'])) {
            throw ValidationException::withMessages(['shop_category_id' => 'Choisissez une catégorie pour publier le produit.']);
        }

        $data['asin'] = strtoupper($data['asin']);
        $data['shop_subcategory_id'] = $this->subcategoryOf($data['shop_category_id'] ?? null, $data['shop_subcategory_id'] ?? null);
        $data['slug'] = ($data['slug'] ?? null) ?: ($product?->slug ?: $this->uniqueSlug($data['title'], $product));
        $data['sort_order'] = $data['sort_order'] ?? 0;
        // Points clés (15 au plus), points forts et points faibles (8 au plus) : un par ligne
        $data['features'] = $this->lines($data['features'] ?? null, 15);
        $data['pros'] = $this->lines($data['pros'] ?? null, 8);
        $data['cons'] = $this->lines($data['cons'] ?? null, 8);
        $data['rating'] = $data['rating'] ?? null;
        $data['is_featured'] = $request->boolean('is_featured');
        // Marque : reliée à sa fiche (créée si nouvelle), nom écrit comme dans la fiche
        $brand = ShopBrand::resolve($data['brand'] ?? null);
        $data['shop_brand_id'] = $brand?->id;
        $data['brand'] = $brand?->name;
        unset($data['photo']);

        return $data;
    }

    /** Texte saisi « un élément par ligne » → liste (null si vide) */
    private function lines(?string $text, int $max): ?array
    {
        $items = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));

        return $items ? array_slice($items, 0, $max) : null;
    }

    /** Sous-catégorie gardée seulement si elle appartient à la catégorie choisie */
    private function subcategoryOf(?int $categoryId, ?int $subcategoryId): ?int
    {
        if (! $categoryId || ! $subcategoryId) {
            return null;
        }

        return ShopSubcategory::whereKey($subcategoryId)->where('shop_category_id', $categoryId)->exists() ? $subcategoryId : null;
    }

    /** Photo personnelle (prioritaire sur l'image Amazon) : envoi, remplacement ou suppression */
    private function savePhoto(Request $request, ShopProduct $product): void
    {
        $old = $product->image_path;

        if ($request->hasFile('photo')) {
            $product->update(['image_path' => $request->file('photo')->store(self::PHOTO_DIR, 'public')]);
        } elseif ($request->boolean('remove_photo')) {
            $product->update(['image_path' => null]);
        }

        if ($old && $old !== $product->image_path) {
            Storage::disk('public')->delete($old);
        }
    }

    private function uniqueSlug(string $title, ?ShopProduct $product = null): string
    {
        // Apostrophes remplacées par un tiret : « l'entraînement » → « l-entrainement »
        $base = Str::limit(Str::slug(str_replace(["'", '’'], ' ', $title)), 170, '') ?: 'produit';
        $slug = $base;
        for ($i = 2; ShopProduct::where('slug', $slug)->when($product, fn ($q) => $q->whereKeyNot($product->id))->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
