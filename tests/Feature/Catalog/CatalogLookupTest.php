<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Actions\FindProductAction;
use Florex\Catalog\Actions\ListColoursAction;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ColourRepository;
use Tests\Feature\DomainTestCase;

/**
 * The lightweight lookups the API and the storefront share: a slug to Product
 * read with nothing eager-loaded, and the colour filter list.
 */
class CatalogLookupTest extends DomainTestCase
{
    public function test_a_product_is_found_by_slug(): void
    {
        $product = Product::factory()->create(['slug' => 'red-rose-bunch']);

        $found = app(FindProductAction::class)->handle('red-rose-bunch');

        $this->assertNotNull($found);
        $this->assertSame($product->id, $found->id);
    }

    public function test_an_inactive_product_is_not_found(): void
    {
        Product::factory()->inactive()->create(['slug' => 'retired-bouquet']);

        $this->assertNull(app(FindProductAction::class)->handle('retired-bouquet'));
    }

    public function test_an_unknown_slug_returns_null_rather_than_throwing(): void
    {
        $this->assertNull(app(FindProductAction::class)->handle('no-such-product'));
    }

    public function test_the_lookup_loads_no_relations(): void
    {
        Product::factory()->create(['slug' => 'red-rose-bunch']);

        $found = app(FindProductAction::class)->handle('red-rose-bunch');

        // The point of this Action over GetProductDetailAction: the related,
        // reviews and rating-breakdown work is not done.
        $this->assertSame([], $found->getRelations());
    }

    public function test_active_colours_come_back_in_order(): void
    {
        $this->colour('White', 2);
        $this->colour('Red', 0);
        $this->colour('Pink', 1);

        $names = app(ListColoursAction::class)->handle()->pluck('name')->all();

        $this->assertSame(['Red', 'Pink', 'White'], $names);
    }

    public function test_an_inactive_colour_is_not_offered(): void
    {
        $this->colour('Red', 0);
        $this->colour('Retired', 1, isActive: false);

        $this->assertSame(['Red'], app(ListColoursAction::class)->handle()->pluck('name')->all());
    }

    public function test_the_colour_list_is_reread_after_the_cache_is_forgotten(): void
    {
        $this->colour('Red', 0);

        $this->assertCount(1, app(ListColoursAction::class)->handle());

        $this->colour('Pink', 1);

        // Still cached until an admin save invalidates it.
        $this->assertCount(1, app(ListColoursAction::class)->handle());

        app(ColourRepository::class)->forget();

        $this->assertCount(2, app(ListColoursAction::class)->handle());
    }

    private function colour(string $name, int $sortOrder, bool $isActive = true): Colour
    {
        return Colour::query()->create([
            'name' => $name,
            'slug' => strtolower($name),
            'hex' => '#ff00aa',
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ]);
    }
}
