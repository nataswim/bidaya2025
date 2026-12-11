<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\ShopSubcategory;
use App\Models\User;
use App\Support\AmazonLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Lot 65 : boutique vitrine (produits Amazon en affiliation, Creators API simulée)
 */
class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.amazon.tag' => 'nataswim-21',
            'services.amazon.marketplace' => 'www.amazon.fr',
            'services.amazon.credential_id' => 'id-test',
            'services.amazon.credential_secret' => 'secret-test',
        ]);
    }

    private function admin(): User
    {
        $role = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'admin', 'display_name' => 'Admin']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function item(string $asin, string $title = 'Plaquettes de natation'): array
    {
        return [
            'asin' => $asin,
            'detailPageURL' => "https://www.amazon.fr/dp/{$asin}?tag=nataswim-21",
            'itemInfo' => [
                'title' => ['displayValue' => $title],
                'byLineInfo' => ['brand' => ['displayValue' => 'Arena']],
                'features' => ['displayValues' => ['Améliore la prise d\'eau', 'Taille M']],
            ],
            'images' => ['primary' => ['large' => ['url' => "https://m.media-amazon.com/images/I/{$asin}.jpg"]]],
        ];
    }

    /** Amazon simulé : jeton, lecture de produits, recherche */
    private function fakeAmazon(): void
    {
        Http::fake([
            'api.amazon.co.uk/auth/o2/token' => Http::response(['access_token' => 'jeton', 'token_type' => 'bearer', 'expires_in' => 3600]),
            'creatorsapi.amazon/catalog/v1/getItems' => function ($request) {
                $items = array_map(fn ($asin) => $this->item($asin), $request['itemIds']);

                return Http::response(['itemsResult' => ['items' => $items]]);
            },
            'creatorsapi.amazon/catalog/v1/searchItems' => Http::response(['searchResult' => [
                'totalResultCount' => 2,
                'items' => [$this->item('B0B8YRG733'), $this->item('B000TEST01', 'Pull buoy')],
            ]]),
        ]);
    }

    private function product(array $attributes = []): ShopProduct
    {
        $category = ShopCategory::firstOrCreate(['slug' => 'materiel'], ['name' => 'Matériel', 'is_active' => true]);

        return ShopProduct::create($attributes + [
            'shop_category_id' => $category->id,
            'asin' => 'B0B8YRG733',
            'title' => 'Plaquettes Arena',
            'slug' => 'plaquettes-arena',
            'brand' => 'Arena',
            'description' => "Idéales pour travailler l'appui.\nTaille M conseillée.",
            'features' => ['Prise d\'eau', 'Taille M'],
            'image_url' => 'https://m.media-amazon.com/images/I/test.jpg',
            'status' => 'published',
        ]);
    }

    public function test_lecture_du_code_produit_dans_les_liens(): void
    {
        foreach ([
            'https://www.amazon.fr/gp/product/B0B8YRG733?th=1&linkCode=ll1&tag=nataswim-21',
            'https://www.amazon.fr/Arena-Plaquettes/dp/B0B8YRG733/ref=sr_1_3?keywords=x',
            'https://www.amazon.fr/gp/aw/d/B0B8YRG733',
            'amazon.fr/dp/B0B8YRG733',
            'b0b8yrg733',
        ] as $link) {
            $this->assertSame('B0B8YRG733', AmazonLink::extractAsin($link), $link);
        }

        $this->assertNull(AmazonLink::extractAsin('https://www.decathlon.fr/p/B0B8YRG733'));
        $this->assertNull(AmazonLink::extractAsin('bonjour'));
    }

    public function test_lien_court_amzn_to_suivi(): void
    {
        Http::fake(['amzn.to/*' => Http::response('', 301, ['Location' => 'https://www.amazon.fr/dp/B0B8YRG733?tag=x'])]);

        $this->assertSame('B0B8YRG733', AmazonLink::extractAsin('https://amzn.to/3abcdef'));
    }

    public function test_lien_d_affiliation(): void
    {
        $this->assertSame(
            'https://www.amazon.fr/gp/product/B0B8YRG733?th=1&linkCode=ll1&tag=nataswim-21',
            AmazonLink::affiliateUrl('b0b8yrg733')
        );
    }

    public function test_import_par_lien_pre_remplit_le_formulaire(): void
    {
        $this->fakeAmazon();

        $this->actingAs($this->admin())
            ->get(route('admin.shop-products.create', ['source' => 'https://www.amazon.fr/dp/B0B8YRG733']))
            ->assertOk()
            ->assertSee('value="B0B8YRG733"', false)
            ->assertSee('Plaquettes de natation')
            ->assertSee('value="Arena"', false)
            ->assertSee('Taille M')
            ->assertSee('m.media-amazon.com/images/I/B0B8YRG733.jpg', false);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'getItems')
            && $r->header('x-marketplace')[0] === 'www.amazon.fr'
            && $r['partnerTag'] === 'nataswim-21'
            && $r->hasHeader('Authorization', 'Bearer jeton'));
    }

    public function test_import_d_un_produit_deja_present_ouvre_sa_fiche(): void
    {
        $this->fakeAmazon();
        $product = $this->product();

        $this->actingAs($this->admin())
            ->get(route('admin.shop-products.create', ['source' => 'B0B8YRG733']))
            ->assertRedirect(route('admin.shop-products.edit', $product));
    }

    public function test_lien_non_reconnu(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.shop-products.create', ['source' => 'https://exemple.com/produit']))
            ->assertRedirect(route('admin.shop-products.create'))
            ->assertSessionHas('error');
    }

    public function test_compte_non_eligible_message_clair(): void
    {
        Http::fake([
            'api.amazon.co.uk/*' => Http::response(['access_token' => 'jeton']),
            'creatorsapi.amazon/*' => Http::response(['message' => 'not eligible', 'reason' => 'AssociateNotEligible'], 403),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.shop-products.create', ['source' => 'B0B8YRG733']))
            ->assertOk()
            ->assertSee('non éligible')
            ->assertSee('value="B0B8YRG733"', false);
    }

    public function test_enregistrement_modification_et_photo_personnelle(): void
    {
        Storage::fake('public');
        $category = ShopCategory::create(['name' => 'Matériel', 'slug' => 'materiel', 'is_active' => true]);
        $sub = ShopSubcategory::create(['shop_category_id' => $category->id, 'name' => 'Plaquettes', 'slug' => 'plaquettes', 'is_active' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.shop-products.store'), [
            'asin' => 'b0b8yrg733', 'title' => 'Plaquettes Arena', 'brand' => 'Arena',
            'description' => 'Mon avis', 'features' => "Point 1\n\nPoint 2\n",
            'image_url' => 'https://m.media-amazon.com/images/I/x.jpg',
            'shop_category_id' => $category->id, 'shop_subcategory_id' => $sub->id, 'status' => 'published',
        ])->assertSessionHasNoErrors();

        $product = ShopProduct::firstOrFail();
        $this->assertSame('B0B8YRG733', $product->asin);
        $this->assertSame(['Point 1', 'Point 2'], $product->features);
        $this->assertSame('plaquettes-arena', $product->slug);
        $this->assertSame($sub->id, $product->shop_subcategory_id);

        // Photo personnelle prioritaire, puis retour à l'image Amazon
        $this->actingAs($admin)->put(route('admin.shop-products.update', $product), [
            'asin' => 'B0B8YRG733', 'title' => 'Plaquettes Arena Power', 'status' => 'published',
            'shop_category_id' => $category->id, 'image_url' => 'https://m.media-amazon.com/images/I/x.jpg',
            'photo' => UploadedFile::fake()->image('photo.jpg', 600, 600),
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('Plaquettes Arena Power', $product->title);
        $this->assertSame('plaquettes-arena', $product->slug); // l'adresse ne change pas
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertStringContainsString('storage/boutique/', $product->image);

        $old = $product->image_path;
        $this->actingAs($admin)->put(route('admin.shop-products.update', $product), [
            'asin' => 'B0B8YRG733', 'title' => 'Plaquettes Arena Power', 'status' => 'published',
            'shop_category_id' => $category->id, 'image_url' => 'https://m.media-amazon.com/images/I/x.jpg', 'remove_photo' => 1,
        ]);
        $product->refresh();
        $this->assertNull($product->image_path);
        Storage::disk('public')->assertMissing($old);
        $this->assertSame('https://m.media-amazon.com/images/I/x.jpg', $product->image);
    }

    public function test_publication_sans_categorie_refusee(): void
    {
        $this->actingAs($this->admin())->post(route('admin.shop-products.store'), [
            'asin' => 'B0B8YRG733', 'title' => 'Test', 'status' => 'published',
        ])->assertSessionHasErrors('shop_category_id');
    }

    public function test_recherche_amazon_et_ajout_de_la_selection(): void
    {
        $this->fakeAmazon();
        $this->product(); // B0B8YRG733 déjà dans la boutique
        $category = ShopCategory::create(['name' => 'Accessoires', 'slug' => 'accessoires', 'is_active' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.shop-products.search', ['q' => 'plaquettes natation']))
            ->assertOk()
            ->assertSee('Pull buoy')
            ->assertSee('Déjà dans la boutique')
            ->assertSee('name="asins[]" value="B000TEST01"', false)
            ->assertDontSee('name="asins[]" value="B0B8YRG733"', false);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'searchItems') && $r['keywords'] === 'plaquettes natation');

        $this->actingAs($admin)->post(route('admin.shop-products.import'), ['asins' => ['B000TEST01'], 'shop_category_id' => $category->id])
            ->assertRedirect(route('admin.shop-products.index', ['status' => 'draft']));

        $added = ShopProduct::where('asin', 'B000TEST01')->firstOrFail();
        $this->assertSame('draft', $added->status);
        $this->assertSame($category->id, $added->shop_category_id);
        $this->assertSame('Arena', $added->brand);
        $this->assertNotNull($added->imported_at);
    }

    public function test_actualiser_l_image_sans_toucher_aux_textes(): void
    {
        $this->fakeAmazon();
        $product = $this->product(['image_url' => 'https://m.media-amazon.com/images/I/ancienne.jpg']);

        $this->actingAs($this->admin())->post(route('admin.shop-products.refresh', $product))->assertSessionHas('success');

        $product->refresh();
        $this->assertSame('https://m.media-amazon.com/images/I/B0B8YRG733.jpg', $product->image_url);
        $this->assertSame('Plaquettes Arena', $product->title);
    }

    public function test_pages_publiques_sans_prix_avec_boutons_et_mention(): void
    {
        $product = $this->product();
        ShopProduct::create(['shop_category_id' => $product->shop_category_id, 'asin' => 'B000BROUIL', 'title' => 'Produit brouillon', 'slug' => 'brouillon', 'status' => 'draft']);

        $this->get(route('shop.index'))->assertOk()->assertSee('Matériel')->assertSee('1 produit');

        $this->get(route('shop.category', 'materiel'))
            ->assertOk()
            ->assertSee('Plaquettes Arena')
            ->assertDontSee('Produit brouillon')
            ->assertSee('Voir le prix')
            ->assertSee('Détails')
            ->assertSee('rel="noopener sponsored nofollow"', false)
            ->assertSee('En tant que Partenaire Amazon')
            ->assertDontSee('€');

        $this->get(route('shop.show', $product))
            ->assertOk()
            ->assertSee('Idéales pour travailler l&#039;appui.<br />', false)
            ->assertSee('Points clés')
            ->assertSee(route('shop.go', $product->id));

        $this->get(route('shop.show', 'brouillon'))->assertNotFound();
    }

    public function test_clic_compte_et_redirige_vers_le_lien_affilie(): void
    {
        $product = $this->product();

        $this->get(route('shop.go', $product->id))
            ->assertRedirect('https://www.amazon.fr/gp/product/B0B8YRG733?th=1&linkCode=ll1&tag=nataswim-21');

        $this->assertSame(1, $product->fresh()->clicks);
    }

    public function test_lien_boutique_dans_le_pied_de_page(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('shop.index'));
    }

    public function test_admin_reserve_aux_administrateurs(): void
    {
        $role = Role::firstOrCreate(['slug' => 'editor'], ['name' => 'editor', 'display_name' => 'Éditeur']);
        $editor = User::factory()->create(['role_id' => $role->id]);

        foreach (['admin.shop-products.index', 'admin.shop-products.search', 'admin.shop-categories.index', 'admin.shop-subcategories.index'] as $route) {
            $this->actingAs($editor)->get(route($route))->assertForbidden();
        }
        $this->actingAs($this->admin())->get(route('admin.shop-products.index'))->assertOk()->assertSee('Importer depuis Amazon');
    }

    public function test_suppression_d_une_categorie_garde_les_produits(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin())->delete(route('admin.shop-categories.destroy', $product->category));

        $this->assertNull($product->fresh()->shop_category_id);
    }

    public function test_avis_nataswim_enregistre_affiche_et_en_donnees_structurees(): void
    {
        $category = ShopCategory::create(['name' => 'Matériel', 'slug' => 'materiel', 'is_active' => true]);

        $this->actingAs($this->admin())->post(route('admin.shop-products.store'), [
            'asin' => 'B0B8YRG733', 'title' => 'Plaquettes Arena', 'brand' => 'Arena', 'status' => 'published',
            'shop_category_id' => $category->id, 'image_url' => 'https://m.media-amazon.com/images/I/x.jpg',
            'rating' => 4, 'pros' => "Bonne prise d'eau\nConfortables", 'cons' => "Élastiques fragiles\n",
        ])->assertSessionHasNoErrors();

        $product = ShopProduct::firstOrFail();
        $this->assertSame(4, $product->rating);
        $this->assertSame(["Bonne prise d'eau", 'Confortables'], $product->pros);
        $this->assertSame(['Élastiques fragiles'], $product->cons);

        $html = $this->get(route('shop.show', $product))
            ->assertOk()
            ->assertSee('Avis Nataswim')
            ->assertSee('4/5')
            ->assertSee('Points forts')
            ->assertSee('Élastiques fragiles')
            // Partage : image du produit, sans la taille de la bannière du site
            ->assertSee('<meta property="og:image" content="https://m.media-amazon.com/images/I/x.jpg">', false)
            ->assertDontSee('og:image:width', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->getContent();

        $schema = $this->productSchema($html);
        $this->assertSame('Product', $schema['@type']);
        $this->assertSame('Arena', $schema['brand']['name']);
        $this->assertSame(4, $schema['review']['reviewRating']['ratingValue']);
        $this->assertSame('Person', $schema['review']['author']['@type']);
        $this->assertSame('Confortables', $schema['review']['positiveNotes']['itemListElement'][1]['name']);
        $this->assertSame('Élastiques fragiles', $schema['review']['negativeNotes']['itemListElement'][0]['name']);
        $this->assertArrayNotHasKey('offers', $schema); // aucun prix
    }

    public function test_produit_sans_avis_pas_de_review(): void
    {
        $product = $this->product();

        $html = $this->get(route('shop.show', $product))->assertOk()->assertDontSee('Avis Nataswim')->getContent();

        $this->assertArrayNotHasKey('review', $this->productSchema($html));
    }

    public function test_image_de_partage_photo_personnelle_en_adresse_complete(): void
    {
        $product = $this->product(['image_path' => 'boutique/photo.jpg']);

        $this->get(route('shop.show', $product))
            ->assertSee('<meta property="og:image" content="' . url('storage/boutique/photo.jpg') . '">', false);
    }

    public function test_guide_d_achat_et_faq_de_la_categorie(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.shop-categories.store'), [
            'name' => 'Plaquettes', 'is_active' => 1,
            'guide' => "Choisissez la taille selon la main.\nCommencez par de petites plaquettes.",
            'faq' => [
                ['q' => 'Quelle taille choisir ?', 'a' => 'Un peu plus grande que la paume.'],
                ['q' => '', 'a' => ''],
                ['q' => 'Question sans réponse', 'a' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $category = ShopCategory::where('slug', 'plaquettes')->firstOrFail();
        $this->assertCount(1, $category->faq);

        $html = $this->get(route('shop.category', $category))
            ->assertOk()
            ->assertSee("Guide d'achat", false)
            ->assertSee('Choisissez la taille selon la main.<br />', false)
            ->assertSee('Quelle taille choisir ?')
            ->assertSee('"@type":"FAQPage"', false)
            ->getContent();

        // Le formulaire d'admin propose le guide et la FAQ
        $this->actingAs($admin)->get(route('admin.shop-categories.edit', $category))
            ->assertOk()->assertSee("Guide d'achat", false)->assertSee('Quelle taille choisir ?');
    }

    public function test_robots_txt_bloque_l_entrainement_ia_et_garde_la_recherche_ia(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        foreach (['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot'] as $bot) {
            $this->assertMatchesRegularExpression("/User-agent: {$bot}\\nDisallow: \\//", $robots);
        }
        foreach (['OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot'] as $bot) {
            $this->assertDoesNotMatchRegularExpression("/User-agent: {$bot}/", $robots); // suivent la règle générale
        }
        $this->assertStringContainsString("User-agent: *\nAllow: /", $robots);
        $this->assertStringContainsString('Disallow: /admin/', $robots);
    }

    /** Bloc JSON-LD « Product » de la page */
    private function productSchema(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            if (($data['@type'] ?? null) === 'Product') {
                return $data;
            }
        }
        $this->fail('Pas de données structurées Product.');
    }

    public function test_import_des_categories_de_depart_sans_doublon(): void
    {
        // Déjà créées par l'admin : gardées telles quelles (alias « Lunettes Masques »)
        $existing = ShopCategory::create(['name' => 'Matériel de natation', 'slug' => 'materiel-de-natation', 'description' => 'Ma description', 'is_active' => true]);
        $existing->subcategories()->create(['name' => 'Lunettes Masques', 'slug' => 'lunettes-masques', 'is_active' => true]);

        $this->artisan('shop:import-categories', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(1, ShopCategory::count());

        $this->artisan('shop:import-categories')->assertSuccessful();

        $this->assertSame(8, ShopCategory::count());
        $this->assertSame(45, ShopSubcategory::count());
        $this->assertSame('Ma description', $existing->fresh()->description);
        $this->assertSame(0, ShopSubcategory::where('name', 'Lunettes et masques')->count());
        $this->assertTrue(ShopCategory::where('slug', 'plongee-et-apnee')->exists());

        // Relancée : rien de plus
        $this->artisan('shop:import-categories')->assertSuccessful();
        $this->assertSame(8, ShopCategory::count());
        $this->assertSame(45, ShopSubcategory::count());
    }

    public function test_categorie_sans_produit_publie_masquee(): void
    {
        $this->product(); // « Matériel » avec 1 produit publié
        ShopCategory::create(['name' => 'Plongée et apnée', 'slug' => 'plongee-et-apnee', 'is_active' => true]);

        $this->get(route('shop.index'))->assertOk()->assertSee('Matériel')->assertDontSee('Plongée et apnée');
    }
}
