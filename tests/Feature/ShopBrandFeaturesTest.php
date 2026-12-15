<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Role;
use App\Models\ShopBrand;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Marques de la boutique : logo depuis la Médiathèque, boutons IA, tri par catégorie, marques à la une
 */
class ShopBrandFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    private function admin(): User
    {
        $role = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'admin', 'display_name' => 'Admin']);

        return $this->admin ??= User::factory()->create(['role_id' => $role->id]);
    }

    private function category(string $name, string $slug): ShopCategory
    {
        return ShopCategory::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
    }

    private function product(ShopBrand $brand, ShopCategory $category, string $title, array $extra = []): ShopProduct
    {
        static $n = 0;
        $n++;

        return ShopProduct::create($extra + [
            'shop_category_id' => $category->id, 'shop_brand_id' => $brand->id, 'brand' => $brand->name,
            'asin' => 'B0TEST' . str_pad((string) $n, 4, '0', STR_PAD_LEFT), 'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title) . '-' . $n, 'status' => 'published',
        ]);
    }

    private function brand(array $extra = []): ShopBrand
    {
        return ShopBrand::create($extra + ['name' => 'Arena', 'slug' => 'arena', 'is_active' => true]);
    }

    private function fakeClaude(array $input): void
    {
        config(['services.anthropic.key' => 'sk-ant-test']);
        Http::swap(new Factory);
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => json_encode($input)]], 'stop_reason' => 'end_turn'])]);
    }

    private function media(string $name, string $mime = 'image/png', int $size = 5000): Media
    {
        $path = 'media/' . $name;
        Storage::disk('public')->put($path, 'image');

        return Media::create(['name' => pathinfo($name, PATHINFO_FILENAME), 'file_name' => $name, 'original_name' => $name,
            'mime_type' => $mime, 'path' => $path, 'size' => $size, 'uploaded_by' => $this->admin()->id]);
    }

    // ---- IA ----

    public function test_ia_description_guide_et_faq_de_la_marque_sans_rien_enregistrer(): void
    {
        $brand = $this->brand();
        $this->product($brand, $this->category('Lunettes', 'lunettes'), 'Lunettes Cobra Ultra Swipe');
        $this->product($brand, $this->category('Lunettes', 'lunettes'), 'Lunettes Python');

        $this->fakeClaude(['description' => "Arena est une marque de natation.\n\n\n\nSes lunettes visent la compétition."]);
        $this->actingAs($this->admin())->postJson(route('admin.shop-brands.optimize'), ['field' => 'description', 'name' => 'Arena', 'brand_id' => $brand->id])
            ->assertOk()->assertJsonPath('proposal.description', "Arena est une marque de natation.\n\nSes lunettes visent la compétition.");

        // Produits et catégories de la marque envoyés à Claude, réponse JSON imposée
        Http::assertSent(function ($request) {
            $body = $request->data();
            $prompt = $body['messages'][0]['content'];

            return str_contains($prompt, 'Lunettes Cobra Ultra Swipe') && str_contains($prompt, 'Lunettes (2)')
                && $body['output_config']['format']['type'] === 'json_schema'
                && str_contains($body['system'], 'aucune date');
        });

        $this->fakeClaude(['guide' => 'Pour la compétition, choisissez les Cobra.']);
        $this->actingAs($this->admin())->postJson(route('admin.shop-brands.optimize'), ['field' => 'guide', 'name' => 'Arena'])
            ->assertOk()->assertJsonPath('proposal.guide', 'Pour la compétition, choisissez les Cobra.');

        $this->fakeClaude(['faq' => [
            ['q' => 'Les lunettes Arena sont-elles anti-buée ?', 'a' => 'Oui, les modèles de la boutique ont un traitement anti-buée.'],
            ['q' => '', 'a' => 'Réponse sans question'],
            ['q' => 'Quel est le prix ?', 'a' => 'Environ 30 €.'],
            ['q' => 'Les lunettes Arena sont-elles anti-buée ?', 'a' => 'Doublon'],
        ]]);
        $this->actingAs($this->admin())->postJson(route('admin.shop-brands.optimize'), ['field' => 'faq', 'name' => 'Arena', 'brand_id' => $brand->id])
            ->assertOk()->assertExactJson(['field' => 'faq', 'proposal' => ['faq' => [
                ['q' => 'Les lunettes Arena sont-elles anti-buée ?', 'a' => 'Oui, les modèles de la boutique ont un traitement anti-buée.'],
            ]]]);

        $this->assertNull($brand->fresh()->description);
        $this->assertNull($brand->fresh()->faq);
    }

    public function test_ia_marque_erreurs_et_acces(): void
    {
        config(['services.anthropic.key' => null]);
        $this->actingAs($this->admin())->postJson(route('admin.shop-brands.optimize'), ['field' => 'guide', 'name' => 'Arena'])
            ->assertStatus(422)->assertJsonPath('message', 'Clé Claude absente : ajoutez ANTHROPIC_API_KEY dans le fichier .env.');

        $this->fakeClaude(['guide' => '']);
        $this->actingAs($this->admin())->postJson(route('admin.shop-brands.optimize'), ['field' => 'logo', 'name' => 'Arena'])
            ->assertStatus(422)->assertJsonValidationErrors('field');
        $this->actingAs($this->admin())->postJson(route('admin.shop-brands.optimize'), ['field' => 'guide', 'name' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->actingAs(User::factory()->create())->postJson(route('admin.shop-brands.optimize'), ['field' => 'guide', 'name' => 'Arena'])
            ->assertForbidden();
    }

    public function test_formulaire_marque_boutons_ia_a_la_une_et_mediatheque(): void
    {
        $brand = $this->brand();

        config(['services.anthropic.key' => null]);
        $this->actingAs($this->admin())->get(route('admin.shop-brands.edit', $brand))
            ->assertOk()->assertDontSee('data-ai-optimize="', false)->assertSee('ANTHROPIC_API_KEY')
            ->assertSee('Choisir dans la Médiathèque')->assertSee('name="is_featured"', false);

        config(['services.anthropic.key' => 'sk-ant-test']);
        $this->actingAs($this->admin())->get(route('admin.shop-brands.edit', $brand))
            ->assertSee('data-ai-optimize="description"', false)
            ->assertSee('data-ai-optimize="guide"', false)
            ->assertSee('data-ai-optimize="faq"', false)
            ->assertSee('window.shopFaqFill', false)
            ->assertSee('form[data-ai-url]', false);

        // La fiche produit utilise le même script
        $category = $this->category('Lunettes', 'lunettes');
        $product = $this->product($brand, $category, 'Lunettes Cobra');
        $this->actingAs($this->admin())->get(route('admin.shop-products.edit', $product))
            ->assertSee('data-ai-key="product_id"', false)->assertSee('form[data-ai-url]', false);
    }

    public function test_marque_a_la_une_enregistree(): void
    {
        $brand = $this->brand();

        $this->actingAs($this->admin())->put(route('admin.shop-brands.update', $brand), ['name' => 'Arena', 'is_active' => 1, 'is_featured' => 1])
            ->assertSessionHasNoErrors();
        $this->assertTrue($brand->fresh()->is_featured);
        $this->actingAs($this->admin())->get(route('admin.shop-brands.index'))->assertSee('À la une');

        $this->actingAs($this->admin())->put(route('admin.shop-brands.update', $brand), ['name' => 'Arena', 'is_active' => 1]);
        $this->assertFalse($brand->fresh()->is_featured);
    }

    // ---- Médiathèque ----

    public function test_liste_des_images_de_la_mediatheque(): void
    {
        Storage::fake('public');
        $this->media('arena-logo.png');
        $this->media('speedo.webp', 'image/webp');
        $this->media('notice.pdf', 'application/pdf');
        $this->media('logo.svg', 'image/svg+xml');
        $this->media('enorme.jpg', 'image/jpeg', 5 * 1024 * 1024);

        $json = $this->actingAs($this->admin())->getJson(route('admin.shop-brands.media'))->assertOk()->json();
        $this->assertEqualsCanonicalizing(['arena-logo', 'speedo'], array_column($json['data'], 'name'));
        $this->assertStringEndsWith('/storage/media/arena-logo.png', collect($json['data'])->firstWhere('name', 'arena-logo')['url']);

        $this->actingAs($this->admin())->getJson(route('admin.shop-brands.media', ['search' => 'arena']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'arena-logo');

        $this->actingAs(User::factory()->create())->getJson(route('admin.shop-brands.media'))->assertForbidden();
    }

    public function test_logo_choisi_dans_la_mediatheque_est_copie(): void
    {
        Storage::fake('public');
        $brand = $this->brand();
        $media = $this->media('arena-logo.png');

        $this->actingAs($this->admin())->put(route('admin.shop-brands.update', $brand), ['name' => 'Arena', 'is_active' => 1, 'media_id' => $media->id])
            ->assertSessionHasNoErrors();

        $logo = $brand->fresh()->logo_path;
        $this->assertStringStartsWith('boutique/marques/arena-', $logo);
        Storage::disk('public')->assertExists($logo);

        // Supprimer le logo de la marque ne touche pas la Médiathèque
        $this->actingAs($this->admin())->put(route('admin.shop-brands.update', $brand), ['name' => 'Arena', 'is_active' => 1, 'remove_logo' => 1]);
        Storage::disk('public')->assertMissing($logo);
        Storage::disk('public')->assertExists('media/arena-logo.png');

        // Un PDF de la Médiathèque est refusé
        $pdf = $this->media('notice.pdf', 'application/pdf');
        $this->actingAs($this->admin())->put(route('admin.shop-brands.update', $brand), ['name' => 'Arena', 'media_id' => $pdf->id])
            ->assertSessionHasErrors('media_id');
    }

    // ---- Pages publiques ----

    public function test_page_marque_triee_par_categorie(): void
    {
        $brand = $this->brand();
        $lunettes = $this->category('Lunettes', 'lunettes');
        $palmes = $this->category('Palmes', 'palmes');
        $this->product($brand, $lunettes, 'Lunettes Cobra');
        $this->product($brand, $lunettes, 'Lunettes Python');
        $this->product($brand, $palmes, 'Palmes Powerfin');
        $this->product($brand, $palmes, 'Palmes brouillon', ['status' => 'draft']);

        $this->get(route('shop.brand', $brand))->assertOk()
            ->assertSee('Lunettes Cobra')->assertSee('Palmes Powerfin')
            ->assertSee('href="' . route('shop.brand', ['brand' => $brand, 'categorie' => 'palmes']) . '"', false)
            ->assertSeeInOrder(['Tous', '3', 'Lunettes', '2', 'Palmes', '1'])
            ->assertDontSee('noindex', false);

        $this->get(route('shop.brand', ['brand' => $brand, 'categorie' => 'palmes']))->assertOk()
            ->assertSee('Palmes Powerfin')->assertDontSee('Lunettes Cobra')->assertDontSee('Palmes brouillon')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="' . route('shop.brand', $brand) . '">', false);

        // Catégorie inconnue : tous les produits
        $this->get(route('shop.brand', ['brand' => $brand, 'categorie' => 'inconnue']))->assertOk()
            ->assertSee('Lunettes Cobra')->assertSee('Palmes Powerfin');
    }

    public function test_pas_de_pastilles_avec_une_seule_categorie(): void
    {
        $brand = $this->brand();
        $this->product($brand, $this->category('Lunettes', 'lunettes'), 'Lunettes Cobra');

        $this->get(route('shop.brand', $brand))->assertOk()->assertDontSee('aria-label="Catégories de la boutique"', false);
    }

    public function test_marques_a_la_une_sur_les_marques_et_l_accueil_de_la_boutique(): void
    {
        $category = $this->category('Lunettes', 'lunettes');
        $arena = $this->brand(['is_featured' => true, 'logo_path' => 'boutique/marques/arena.png']);
        $speedo = ShopBrand::create(['name' => 'Speedo', 'slug' => 'speedo', 'is_active' => true]);
        $vide = ShopBrand::create(['name' => 'Vide', 'slug' => 'vide', 'is_active' => true, 'is_featured' => true]);
        $cachee = ShopBrand::create(['name' => 'Cachée', 'slug' => 'cachee', 'is_active' => false, 'is_featured' => true]);
        $this->product($arena, $category, 'Lunettes Cobra');
        $this->product($speedo, $category, 'Lunettes Speedo');
        $this->product($cachee, $category, 'Lunettes cachées');

        $this->get(route('shop.brands'))->assertOk()
            ->assertSeeInOrder(['Marques à la une', 'arena.png', 'Toutes les marques', 'Arena', 'Speedo'], false)
            ->assertDontSee('href="' . route('shop.brand', $vide) . '"', false)
            ->assertDontSee('Cachée');

        $this->get(route('shop.index'))->assertOk()
            ->assertSee('Nos marques à la une')
            ->assertSee('href="' . route('shop.brand', $arena) . '"', false)
            ->assertDontSee('href="' . route('shop.brand', $speedo) . '"', false);

        // Aucune marque à la une : pas de section
        $arena->update(['is_featured' => false]);
        $this->get(route('shop.index'))->assertDontSee('Nos marques à la une');
        $this->get(route('shop.brands'))->assertDontSee('Marques à la une');
    }
}
