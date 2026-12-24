<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * Shop, category and search render the FLOREX prototype's markup with the
 * catalogue's own data.
 */
class ShopPagesMarkupTest extends StorefrontTestCase
{
    public function test_a_category_page_is_the_shop_with_that_chip_active(): void
    {
        $category = Category::factory()->create(['name' => 'Zz Orchids', 'slug' => 'zz-orchids']);
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Zz Moth Orchid']);
        ProductVariant::factory()->pricedAt(64900)->create(['product_id' => $product->id]);

        $response = $this->get(route('category', 'zz-orchids'))
            ->assertOk()
            ->assertSee('shop-hero-inner', false)
            ->assertSee('Zz Moth Orchid');

        $this->assertMatchesRegularExpression(
            '#class="category-chip active"\s+href="'.preg_quote(route('category', 'zz-orchids'), '#').'"#',
            $response->getContent(),
        );
    }

    public function test_the_categories_page_links_each_category_in_prototype_cards(): void
    {
        Category::factory()->create(['name' => 'Zz Orchids', 'slug' => 'zz-orchids', 'description' => null]);

        $this->get(route('categories'))
            ->assertOk()
            ->assertSee('Flower Categories')
            ->assertSee('class="simple-card card-link" href="'.route('category', 'zz-orchids').'"', false)
            ->assertSee('Explore zz orchids and related FLOREX collections.');
    }

    public function test_search_uses_the_prototype_results_grid(): void
    {
        $this->signIn();
        $product = Product::factory()->create(['name' => 'Zz Sunburst Gerbera']);
        ProductVariant::factory()->pricedAt(39900)->create(['product_id' => $product->id]);

        $this->get(route('search', ['q' => 'Sunburst']))
            ->assertOk()
            ->assertSee('Find Your Flowers')
            ->assertSee('value="Sunburst"', false)
            ->assertSee('class="search-product"', false)
            ->assertSee('Zz Sunburst Gerbera')
            ->assertSee('₹399');
    }
}
