<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * The catalogue endpoints.
 *
 * The shop, a category and search are one Action with different fields filled
 * in, so these tests check that they agree - and that the price on a card is
 * the price the product page then quotes.
 */
class CatalogEndpointsTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Prices are for approved customers; PriceVisibilityTest covers everyone else.
        $this->withToken($this->customerWithToken()[1]);
    }

    public function test_the_shop_returns_cards_with_the_variant_price_and_pagination_meta(): void
    {
        $product = Product::factory()->create(['name' => 'Red Rose Bouquet']);
        ProductVariant::factory()->for($product)->create(['price_paise' => 79500, 'mrp_paise' => 99500]);

        $this->getJson($this->url('products'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Red Rose Bouquet')
            // Price comes from the variant, never the product.
            ->assertJsonPath('data.0.price.paise', 79500)
            ->assertJsonPath('data.0.price.display', '₹795')
            ->assertJsonPath('data.0.mrp.paise', 99500)
            // Derived from the pair, not stored, so it cannot go stale.
            ->assertJsonPath('data.0.discount_percent', 20)
            ->assertJsonPath('data.0.is_available', true)
            ->assertJsonStructure(['meta' => ['current_page', 'per_page', 'total', 'last_page']]);
    }

    public function test_a_product_with_no_sellable_variant_is_not_available(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->inactive()->create();

        $this->getJson($this->url('products'))
            ->assertOk()
            ->assertJsonPath('data.0.is_available', false)
            ->assertJsonPath('data.0.price', null);
    }

    public function test_the_shop_does_not_issue_a_query_per_card(): void
    {
        foreach (range(1, 6) as $i) {
            $product = Product::factory()->create(['name' => "Bouquet {$i}"]);
            ProductVariant::factory()->for($product)->create(['price_paise' => 50000 + $i, 'is_default' => false]);
            ProductVariant::factory()->for($product)->create(['price_paise' => 90000 + $i, 'is_default' => false]);
            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => "images/bouquet-{$i}.webp",
                'sort_order' => 0,
            ]);
        }

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->getJson($this->url('products'))
            ->assertOk()
            ->assertJsonPath('meta.total', 6);

        // Price selection reads already-loaded variants, so the count is driven
        // by the eager loads and not by the number of cards. Six products with
        // two variants each would be 12+ extra queries if it regressed.
        $this->assertLessThan(
            12,
            $queries,
            "The shop issued {$queries} queries for 6 products - something is loading per card",
        );
    }

    public function test_the_discount_percentage_is_floored_not_rounded(): void
    {
        $product = Product::factory()->create(['slug' => 'floored-discount']);
        // 59900 -> 49900 is a 16.69% saving.
        ProductVariant::factory()->for($product)->create(['price_paise' => 49900, 'mrp_paise' => 59900]);

        // 16, never 17. Advertising a 16.69% saving as 17% off is a claim a
        // regulator reads literally, and the storefront floors too - the two
        // must quote the same number.
        $this->getJson($this->url('products'))
            ->assertOk()
            ->assertJsonPath('data.0.discount_percent', 16);

        $this->getJson($this->url('products/floored-discount'))
            ->assertOk()
            ->assertJsonPath('data.product.discount_percent', 16)
            ->assertJsonPath('data.product.variants.0.discount_percent', 16);
    }

    public function test_an_inactive_default_variant_does_not_set_the_price(): void
    {
        $product = Product::factory()->create(['slug' => 'mixed-variants']);

        // An admin marked this default, then deactivated it. It must be ignored
        // rather than quoted.
        ProductVariant::factory()->for($product)->inactive()->create([
            'name' => 'Retired grand bouquet',
            'price_paise' => 250000,
            'is_default' => true,
            'sort_order' => 0,
        ]);
        ProductVariant::factory()->for($product)->create([
            'name' => 'Standard',
            'price_paise' => 89900,
            'is_default' => false,
            'sort_order' => 1,
        ]);
        ProductVariant::factory()->for($product)->create([
            'name' => 'Petite',
            'price_paise' => 49900,
            'is_default' => false,
            'sort_order' => 2,
        ]);

        // No active default, so the cheapest active variant is quoted - not the
        // first one the repository happened to load.
        $this->getJson($this->url('products'))
            ->assertOk()
            ->assertJsonPath('data.0.price.paise', 49900)
            ->assertJsonPath('data.0.is_available', true);
    }

    public function test_an_inactive_product_is_never_listed(): void
    {
        Product::factory()->inactive()->create();

        $this->getJson($this->url('products'))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_a_category_slug_filters_the_shop(): void
    {
        $roses = Category::factory()->create(['slug' => 'roses']);
        $lilies = Category::factory()->create(['slug' => 'lilies']);

        Product::factory()->for($roses, 'category')->create(['name' => 'Rose Posy']);
        Product::factory()->for($lilies, 'category')->create(['name' => 'Lily Spray']);

        $this->getJson($this->url('products?category=roses'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.category', 'roses')
            ->assertJsonPath('data.0.name', 'Rose Posy');
    }

    public function test_an_unknown_category_is_a_404_not_an_empty_page(): void
    {
        $this->getJson($this->url('products?category=no-such-category'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_an_unknown_sort_is_refused_rather_than_silently_reordered(): void
    {
        $this->getJson($this->url('products?sort=cheapest'))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['errors' => ['sort']]]);
    }

    public function test_per_page_is_capped_server_side(): void
    {
        $this->getJson($this->url('products?per_page=5000'))
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['errors' => ['per_page']]]);
    }

    public function test_the_product_page_carries_gallery_variants_and_reviews(): void
    {
        $product = Product::factory()->create([
            'slug' => 'red-rose-bouquet',
            'description' => 'A dozen roses.',
        ]);
        ProductVariant::factory()->for($product)->create(['name' => 'Standard', 'price_paise' => 79500]);
        ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => 'images/rose.webp',
            'alt' => 'Roses',
            'sort_order' => 0,
        ]);

        $response = $this->getJson($this->url('products/red-rose-bouquet'))->assertOk();

        $response->assertJsonPath('data.product.slug', 'red-rose-bouquet')
            ->assertJsonPath('data.product.description', 'A dozen roses.')
            ->assertJsonPath('data.product.variants.0.name', 'Standard')
            ->assertJsonPath('data.product.price_from.paise', 79500)
            ->assertJsonPath('data.product.images.0.alt', 'Roses')
            ->assertJsonPath('data.reviews.data', [])
            ->assertJsonStructure([
                'data' => [
                    'reviews' => ['meta' => ['current_page', 'total']],
                    'rating_breakdown',
                ],
            ]);

        // An absolute URL: the Flutter client cannot resolve a relative one.
        $this->assertStringStartsWith('http', (string) $response->json('data.product.images.0.url'));
    }

    public function test_an_unknown_product_slug_is_a_404_envelope(): void
    {
        $this->getJson($this->url('products/not-a-real-product'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->getJson($this->url('products/not-a-real-product/related'))->assertStatus(404);
        $this->getJson($this->url('products/not-a-real-product/reviews'))->assertStatus(404);
    }

    public function test_an_inactive_product_is_a_404_on_its_own_page(): void
    {
        Product::factory()->inactive()->create(['slug' => 'withdrawn-product']);

        $this->getJson($this->url('products/withdrawn-product'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_search_requires_a_term_and_then_filters_like_the_shop(): void
    {
        Product::factory()->create(['name' => 'Jasmine Garland']);
        Product::factory()->create(['name' => 'Marigold Garland']);

        $this->getJson($this->url('search'))
            ->assertStatus(422)
            ->assertJsonPath('error.errors.q.0', 'Please enter something to search for.');

        $this->getJson($this->url('search?q=Jasmine'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.query', 'Jasmine')
            ->assertJsonPath('data.0.name', 'Jasmine Garland');
    }

    public function test_categories_are_one_level_with_an_empty_children_list(): void
    {
        Category::factory()->create(['name' => 'Flowers', 'sort_order' => 0]);
        Category::factory()->create(['name' => 'Roses', 'sort_order' => 1]);

        // The app reads `children`; it stays, always empty.
        $this->getJson($this->url('categories'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Flowers')
            ->assertJsonPath('data.0.children', [])
            ->assertJsonPath('data.1.name', 'Roses');
    }
}
