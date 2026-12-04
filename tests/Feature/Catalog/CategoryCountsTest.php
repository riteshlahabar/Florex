<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Actions\ListCategoriesWithCountsAction;
use Florex\Catalog\Actions\ListProductsAction;
use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Tests\Feature\DomainTestCase;

/**
 * The shop sidebar's per-category counts.
 *
 * The count must respect the same sellable predicate as the listing, or the
 * sidebar advertises a category whose products cannot be bought - "Roses (3)"
 * leading to one product is worse than no count at all.
 */
class CategoryCountsTest extends DomainTestCase
{
    private ListCategoriesWithCountsAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(ListCategoriesWithCountsAction::class);
    }

    public function test_it_counts_sellable_products(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);
        $this->sellableProduct($category);
        $this->sellableProduct($category);

        $this->assertSame(2, $this->countFor('Roses'));
    }

    public function test_an_inactive_product_is_not_counted(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);
        $this->sellableProduct($category);

        $hidden = Product::factory()->inactive()->create(['category_id' => $category->id]);
        ProductVariant::factory()->create(['product_id' => $hidden->id]);

        $this->assertSame(1, $this->countFor('Roses'));
    }

    public function test_a_product_whose_only_variant_is_inactive_is_not_counted(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);
        $this->sellableProduct($category);

        // Active product, but nothing a customer can actually add to a cart.
        $unbuyable = Product::factory()->create(['category_id' => $category->id]);
        ProductVariant::factory()->inactive()->create(['product_id' => $unbuyable->id]);

        $this->assertSame(1, $this->countFor('Roses'));
    }

    public function test_a_product_with_no_variant_at_all_is_not_counted(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);
        $this->sellableProduct($category);
        Product::factory()->create(['category_id' => $category->id]);

        $this->assertSame(1, $this->countFor('Roses'));
    }

    public function test_an_empty_category_is_listed_with_a_zero_count(): void
    {
        Category::factory()->create(['name' => 'Orchids']);

        $this->assertSame(0, $this->countFor('Orchids'));
    }

    public function test_an_inactive_category_is_not_listed_at_all(): void
    {
        Category::factory()->inactive()->create(['name' => 'Retired']);

        $this->assertNull(
            $this->action->handle()->firstWhere('name', 'Retired')
        );
    }

    public function test_products_in_another_category_are_not_counted(): void
    {
        $roses = Category::factory()->create(['name' => 'Roses']);
        $lilies = Category::factory()->create(['name' => 'Lilies']);

        $this->sellableProduct($roses);
        $this->sellableProduct($lilies);
        $this->sellableProduct($lilies);

        $this->assertSame(1, $this->countFor('Roses'));
        $this->assertSame(2, $this->countFor('Lilies'));
    }

    public function test_the_count_matches_what_the_listing_returns(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);
        $this->sellableProduct($category);
        $this->sellableProduct($category);

        $unbuyable = Product::factory()->create(['category_id' => $category->id]);
        ProductVariant::factory()->inactive()->create(['product_id' => $unbuyable->id]);

        // The number in the sidebar must be the number of cards on the page.
        $listed = app(ListProductsAction::class)
            ->handle(new ProductFilters(availableOnly: true), $category)
            ->total();

        $this->assertSame($listed, $this->countFor('Roses'));
    }

    private function countFor(string $categoryName): ?int
    {
        $category = $this->action->handle()->firstWhere('name', $categoryName);

        return $category === null ? null : (int) $category->products_count;
    }

    private function sellableProduct(Category $category): Product
    {
        $product = Product::factory()->create(['category_id' => $category->id]);

        ProductVariant::factory()->create(['product_id' => $product->id]);

        return $product;
    }
}
