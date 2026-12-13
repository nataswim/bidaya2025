<?php

namespace Tests\Feature;

use App\Models\ShopCategory;
use App\Models\ShopProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Bandeau défilant des produits « À la une » au-dessus du pied de page du site public
 */
class ShopMarqueeTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): ShopProduct
    {
        $category = ShopCategory::firstOrCreate(['slug' => 'materiel'], ['name' => 'Matériel', 'is_active' => true]);

        return ShopProduct::create($attributes + [
            'shop_category_id' => $category->id,
            'asin' => 'B0B8YRG733',
            'title' => 'Plaquettes Arena',
            'slug' => 'plaquettes-arena',
            'image_url' => 'https://m.media-amazon.com/images/I/plaquettes.jpg',
            'status' => 'published',
            'is_featured' => true,
        ]);
    }

    public function test_bandeau_affiche_les_produits_a_la_une_au_dessus_du_pied_de_page(): void
    {
        $this->product();
        $this->product(['asin' => 'B000000002', 'title' => 'Brouillon à la une', 'slug' => 'brouillon', 'status' => 'draft']);
        $this->product(['asin' => 'B000000003', 'title' => 'Pas à la une', 'slug' => 'pas-une', 'is_featured' => false]);
        $this->product(['asin' => 'B000000004', 'title' => 'Sans image', 'slug' => 'sans-image', 'image_url' => null]);

        $html = $this->get(route('guide'))
            ->assertOk()
            ->assertSee('Le matériel à la une')
            ->assertSee('href="' . route('shop.show', 'plaquettes-arena') . '"', false)
            ->assertSee('https://m.media-amazon.com/images/I/plaquettes.jpg', false)
            ->assertDontSee('Brouillon à la une')
            ->assertDontSee('Pas à la une')
            ->assertDontSee('Sans image')
            ->getContent();

        // Avant le pied de page ; deux copies pour la boucle, la seconde cachée aux lecteurs d'écran et au clavier
        $this->assertLessThan(strpos($html, '<footer class="nf"'), strpos($html, 'class="sm"'));
        $this->assertSame(2, substr_count($html, '>Plaquettes Arena</span>'));
        $this->assertMatchesRegularExpression('/<ul class="sm__list"\s+aria-hidden="true"\s*>/', $html);
        $this->assertSame(1, preg_match_all('/class="sm__item"\s+tabindex="-1"/', $html));
    }

    public function test_bandeau_absent_sans_produit_a_la_une_et_sur_la_boutique(): void
    {
        $this->get(route('guide'))->assertOk()->assertDontSee('class="sm"', false);

        $product = $this->product();
        Cache::forget(ShopProduct::MARQUEE_CACHE);

        $this->get(route('guide'))->assertSee('class="sm"', false);
        $this->get(route('shop.index'))->assertOk()->assertDontSee('class="sm"', false);
        $this->get(route('shop.show', $product))->assertOk()->assertDontSee('class="sm"', false);
        $this->get(route('shop.brands'))->assertOk()->assertDontSee('class="sm"', false);
    }

    public function test_bandeau_absent_des_pages_outils(): void
    {
        $this->product();

        $this->get(route('tools.index'))->assertOk()->assertDontSee('class="sm"', false);
    }

    public function test_cache_vide_quand_un_produit_change(): void
    {
        $product = $this->product();
        $this->assertCount(1, ShopProduct::marquee());

        $product->update(['is_featured' => false]);
        $this->assertCount(0, ShopProduct::marquee());

        $product->update(['is_featured' => true]);
        $this->assertCount(1, ShopProduct::marquee());
        $product->delete();
        $this->assertCount(0, ShopProduct::marquee());
    }
}
