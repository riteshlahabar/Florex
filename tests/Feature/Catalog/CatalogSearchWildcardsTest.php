<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Support\Admin\TableQuery;
use Florex\Catalog\Actions\ListProductsAction;
use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ColourRepository;
use Tests\Feature\DomainTestCase;

/**
 * A typed `%` or `_` is a character to find, not a LIKE wildcard - on the
 * storefront search and on every Catalog admin list.
 */
class CatalogSearchWildcardsTest extends DomainTestCase
{
    public function test_the_storefront_search_matches_wildcards_literally(): void
    {
        $this->sellable('Roses 50% off');
        $this->sellable('Roses 500');
        $this->sellable('Lily_White');
        $this->sellable('LilyXWhite');

        $this->assertSame(['Roses 50% off'], $this->shop('50%'));
        $this->assertSame(['Lily_White'], $this->shop('y_W'));
        $this->assertSame(['Roses 50% off'], $this->shop('%'));
    }

    public function test_the_admin_lists_match_wildcards_literally(): void
    {
        Product::factory()->create(['name' => 'Gerbera 20% pack']);
        Product::factory()->create(['name' => 'Gerbera 200']);
        Category::factory()->create(['name' => 'Wild_Flowers']);
        Category::factory()->create(['name' => 'WildXFlowers']);
        Colour::factory()->create(['name' => 'Pink_Blush']);
        Colour::factory()->create(['name' => 'PinkXBlush']);

        $this->assertSame(['Gerbera 20% pack'], $this->names(app(ProductAdminRepository::class), '20%'));
        $this->assertSame(['Wild_Flowers'], $this->names(app(CategoryRepository::class), 'd_F'));
        $this->assertSame(['Pink_Blush'], $this->names(app(ColourRepository::class), 'k_B'));
    }

    private function sellable(string $name): void
    {
        $product = Product::factory()->create(['name' => $name]);
        ProductVariant::factory()->create(['product_id' => $product->id]);
    }

    /**
     * @return array<int, string>
     */
    private function shop(string $term): array
    {
        return collect(app(ListProductsAction::class)->handle((new ProductFilters)->forSearch($term))->items())
            ->pluck('name')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function names(ProductAdminRepository|CategoryRepository|ColourRepository $repository, string $term): array
    {
        return collect($repository->paginateForTable(new TableQuery(search: $term))->items())
            ->pluck('name')
            ->all();
    }
}
