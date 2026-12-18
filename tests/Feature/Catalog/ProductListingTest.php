<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Actions\ListProductsAction;
use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Enums\ProductSort;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Tests\Feature\DomainTestCase;

/**
 * The one listing query behind /shop, /category/{slug} and /search. Price
 * sorting and price filtering must resolve in SQL, because a PHP sort applied
 * after pagination returns the wrong rows.
 */
class ProductListingTest extends DomainTestCase
{
    private ListProductsAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(ListProductsAction::class);
    }

    public function test_inactive_products_are_never_listed(): void
    {
        $this->productPricedAt(10000);
        $hidden = Product::factory()->inactive()->create();
        ProductVariant::factory()->pricedAt(5000)->create(['product_id' => $hidden->id]);

        $results = $this->action->handle(new ProductFilters);

        $this->assertCount(1, $results);
        $this->assertNotContains($hidden->id, $results->pluck('id')->all());
    }

    public function test_price_low_sorts_by_the_cheapest_sellable_variant(): void
    {
        $this->productPricedAt(50000, 'Mid');
        $this->productPricedAt(10000, 'Cheap');
        $this->productPricedAt(90000, 'Dear');

        $names = $this->action
            ->handle(new ProductFilters(sort: ProductSort::PriceLow))
            ->pluck('name')
            ->all();

        $this->assertSame(['Cheap', 'Mid', 'Dear'], $names);
    }

    public function test_price_high_sorts_the_other_way(): void
    {
        $this->productPricedAt(50000, 'Mid');
        $this->productPricedAt(10000, 'Cheap');
        $this->productPricedAt(90000, 'Dear');

        $names = $this->action
            ->handle(new ProductFilters(sort: ProductSort::PriceHigh))
            ->pluck('name')
            ->all();

        $this->assertSame(['Dear', 'Mid', 'Cheap'], $names);
    }

    public function test_price_sorting_survives_pagination(): void
    {
        foreach ([70000, 30000, 90000, 10000, 50000] as $index => $price) {
            $this->productPricedAt($price, 'P'.$index);
        }

        $page = $this->action->handle(new ProductFilters(sort: ProductSort::PriceLow, perPage: 2));

        $this->assertSame(5, $page->total());
        $this->assertSame([10000, 30000], $page->pluck('min_price_paise')->map('intval')->all());
    }

    public function test_an_inactive_variant_is_ignored_when_sorting_by_price(): void
    {
        $product = $this->productPricedAt(50000, 'Rose');
        ProductVariant::factory()->inactive()->pricedAt(100)->create(['product_id' => $product->id]);

        $cheaper = $this->productPricedAt(60000, 'Lily');

        $names = $this->action
            ->handle(new ProductFilters(sort: ProductSort::PriceLow))
            ->pluck('name')
            ->all();

        $this->assertSame(['Rose', 'Lily'], $names);
        $this->assertNotNull($cheaper);
    }

    public function test_featured_products_come_first_by_default(): void
    {
        $this->productPricedAt(10000, 'Plain');
        $featured = $this->productPricedAt(90000, 'Featured');
        $featured->update(['is_featured' => true]);

        $names = $this->action->handle(new ProductFilters)->pluck('name')->all();

        $this->assertSame(['Featured', 'Plain'], $names);
    }

    public function test_name_sorting_is_alphabetical_in_both_directions(): void
    {
        $this->productPricedAt(10000, 'Zinnia');
        $this->productPricedAt(10000, 'Aster');

        $this->assertSame(
            ['Aster', 'Zinnia'],
            $this->action->handle(new ProductFilters(sort: ProductSort::NameAsc))->pluck('name')->all()
        );
        $this->assertSame(
            ['Zinnia', 'Aster'],
            $this->action->handle(new ProductFilters(sort: ProductSort::NameDesc))->pluck('name')->all()
        );
    }

    public function test_search_matches_the_name_and_the_sku(): void
    {
        $rose = $this->productPricedAt(10000, 'Red Rose Bunch');
        $this->productPricedAt(10000, 'Marigold Pack');

        $this->assertSame(
            [$rose->id],
            $this->action->handle(new ProductFilters(search: 'Rose'))->pluck('id')->all()
        );
        $this->assertSame(
            [$rose->id],
            $this->action->handle(new ProductFilters(search: $rose->sku))->pluck('id')->all()
        );
    }

    public function test_a_category_page_includes_its_child_categories(): void
    {
        $parent = Category::factory()->create(['name' => 'Bouquets']);
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $inParent = $this->productPricedAt(10000, 'Parent Product');
        $inParent->update(['category_id' => $parent->id]);

        $inChild = $this->productPricedAt(10000, 'Child Product');
        $inChild->update(['category_id' => $child->id]);

        $this->productPricedAt(10000, 'Unrelated');

        $ids = $this->action->handle(new ProductFilters, $parent)->pluck('id')->all();

        $this->assertCount(2, $ids);
        $this->assertContains($inParent->id, $ids);
        $this->assertContains($inChild->id, $ids);
    }

    public function test_the_colour_filter_matches_any_of_the_chosen_colours(): void
    {
        $red = Colour::query()->create(['name' => 'Red', 'slug' => 'red', 'hex' => '#ff0000']);
        $white = Colour::query()->create(['name' => 'White', 'slug' => 'white', 'hex' => '#ffffff']);

        $redProduct = $this->productPricedAt(10000, 'Red Roses');
        $redProduct->colours()->attach($red->id);

        $whiteProduct = $this->productPricedAt(10000, 'White Lilies');
        $whiteProduct->colours()->attach($white->id);

        $this->productPricedAt(10000, 'Colourless');

        $ids = $this->action
            ->handle(new ProductFilters(colourIds: [$red->id, $white->id]))
            ->pluck('id')
            ->all();

        $this->assertCount(2, $ids);
        $this->assertContains($redProduct->id, $ids);
        $this->assertContains($whiteProduct->id, $ids);
    }

    public function test_the_price_range_filter_bounds_both_ends(): void
    {
        $this->productPricedAt(10000, 'Cheap');
        $mid = $this->productPricedAt(50000, 'Mid');
        $this->productPricedAt(90000, 'Dear');

        $ids = $this->action
            ->handle(new ProductFilters(minPaise: 20000, maxPaise: 60000))
            ->pluck('id')
            ->all();

        $this->assertSame([$mid->id], $ids);
    }

    public function test_available_only_hides_a_product_with_no_sellable_variant(): void
    {
        $this->productPricedAt(10000, 'Buyable');

        $unbuyable = Product::factory()->create(['name' => 'Sold Out']);
        ProductVariant::factory()->inactive()->create(['product_id' => $unbuyable->id]);

        $names = $this->action
            ->handle(new ProductFilters(availableOnly: true))
            ->pluck('name')
            ->all();

        $this->assertSame(['Buyable'], $names);
    }

    public function test_available_only_hides_sold_out_and_fully_held_products(): void
    {
        $this->productPricedAt(10000, 'Buyable');

        $soldOut = Product::factory()->create(['name' => 'Sold Out']);
        ProductVariant::factory()->withStock(0)->create(['product_id' => $soldOut->id]);
        // Stock only on a variant that is switched off does not count.
        ProductVariant::factory()->inactive()->withStock(5)->create(['product_id' => $soldOut->id]);

        $held = Product::factory()->create(['name' => 'All Held']);
        ProductVariant::factory()->withStock(3)->create(['product_id' => $held->id])
            ->forceFill(['reserved_stock' => 3])->save();

        $names = $this->action
            ->handle(new ProductFilters(availableOnly: true))
            ->pluck('name')
            ->all();

        $this->assertSame(['Buyable'], $names);
        $this->assertCount(3, $this->action->handle(new ProductFilters));
    }

    public function test_filters_from_request_normalise_untrusted_input(): void
    {
        $filters = ProductFilters::fromRequest([
            'sort' => 'definitely-not-a-sort',
            'q' => '  roses  ',
            'colour_ids' => ['3', 'nonsense', '7'],
            'available_only' => 'true',
            'min_paise' => 'abc',
        ]);

        $this->assertSame(ProductSort::Featured, $filters->sort);
        $this->assertSame('roses', $filters->search);
        $this->assertSame([3, 7], $filters->colourIds);
        $this->assertTrue($filters->availableOnly);
        $this->assertNull($filters->minPaise);
    }

    public function test_a_blank_search_term_does_not_filter_anything_out(): void
    {
        $this->productPricedAt(10000);

        $filters = ProductFilters::fromRequest(['q' => '   ']);

        $this->assertNull($filters->search);
        $this->assertCount(1, $this->action->handle($filters));
    }

    private function productPricedAt(int $pricePaise, ?string $name = null): Product
    {
        $product = $name === null
            ? Product::factory()->create()
            : Product::factory()->create(['name' => $name]);

        ProductVariant::factory()->pricedAt($pricePaise)->create(['product_id' => $product->id]);

        return $product;
    }
}
