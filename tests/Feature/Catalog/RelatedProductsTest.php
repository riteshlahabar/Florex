<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Actions\GetDisplayPriceAction;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\ProductRepository;
use Illuminate\Support\Facades\DB;
use Tests\Feature\DomainTestCase;

/**
 * Related products come from two branches - admin-curated pivot rows, topped up
 * from the same category - and **both must hand back fully prepared models.**
 *
 * The curated branch once eager-loaded only unordered images, so a curated
 * related card cost two extra queries and could show a different photo than the
 * same product's card in the shop grid, while a fallback one cost none. Nothing
 * errored; the page was a 200 either way. It was visible only by counting
 * queries or by comparing two renderings of the same product.
 */
class RelatedProductsTest extends DomainTestCase
{
    private ProductRepository $products;

    protected function setUp(): void
    {
        parent::setUp();

        $this->products = app(ProductRepository::class);
    }

    public function test_curated_related_products_keep_the_admins_pivot_order(): void
    {
        $product = $this->product('Subject');
        $first = $this->product('First Pick');
        $second = $this->product('Second Pick');

        $product->relatedProducts()->attach($second->id, ['sort_order' => 1]);
        $product->relatedProducts()->attach($first->id, ['sort_order' => 0]);

        $related = $this->products->relatedFor($product, 4);

        $this->assertSame(['First Pick', 'Second Pick'], $related->pluck('name')->all());
    }

    public function test_the_curated_branch_eager_loads_everything_a_card_needs(): void
    {
        $product = $this->product('Subject');
        $related = $this->product('Curated');
        $product->relatedProducts()->attach($related->id, ['sort_order' => 0]);

        $loaded = $this->products->relatedFor($product, 4)->first();

        $this->assertTrue($loaded->relationLoaded('variants'));
        $this->assertTrue($loaded->relationLoaded('category'));
        $this->assertTrue($loaded->relationLoaded('images'));
    }

    public function test_rendering_curated_related_cards_costs_no_extra_queries(): void
    {
        $product = $this->product('Subject');

        foreach (range(1, 4) as $index) {
            $related = $this->product('Curated '.$index);
            $product->relatedProducts()->attach($related->id, ['sort_order' => $index]);
        }

        $cards = $this->products->relatedFor($product, 4);
        $this->assertCount(4, $cards);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        foreach ($cards as $card) {
            app(GetDisplayPriceAction::class)->handle($card);
            $card->category?->name;
            $card->images->first();
        }

        $this->assertSame(0, $queries, 'A curated related card must not query per card.');
    }

    public function test_the_fallback_branch_also_costs_no_extra_queries(): void
    {
        $category = Category::factory()->create();
        $product = $this->product('Subject', $category);

        foreach (range(1, 3) as $index) {
            $this->product('Sibling '.$index, $category);
        }

        $cards = $this->products->relatedFor($product, 4);
        $this->assertCount(3, $cards);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        foreach ($cards as $card) {
            app(GetDisplayPriceAction::class)->handle($card);
            $card->category?->name;
        }

        $this->assertSame(0, $queries);
    }

    public function test_images_are_ordered_the_same_way_in_both_branches(): void
    {
        $category = Category::factory()->create();
        $subject = $this->product('Subject', $category);

        $curated = $this->productWithGallery('Curated', $category);
        $subject->relatedProducts()->attach($curated->id, ['sort_order' => 0]);

        $fallbackSource = $this->productWithGallery('Sibling', $category);

        $curatedCard = $this->products->relatedFor($subject, 1)->first();
        $gridCard = $this->products->byCategory($category->id, 8)->firstWhere('id', $fallbackSource->id);

        // Both must present the admin's primary image first, not an arbitrary row.
        $this->assertSame('primary.jpg', $curatedCard->images->first()->path);
        $this->assertSame('primary.jpg', $gridCard->images->first()->path);
    }

    public function test_curated_picks_are_topped_up_from_the_same_category(): void
    {
        $category = Category::factory()->create();
        $subject = $this->product('Subject', $category);

        $curated = $this->product('Curated', $category);
        $subject->relatedProducts()->attach($curated->id, ['sort_order' => 0]);

        $this->product('Sibling A', $category);
        $this->product('Sibling B', $category);

        $related = $this->products->relatedFor($subject, 3);

        $this->assertCount(3, $related);
        $this->assertSame('Curated', $related->first()->name);
        $this->assertNotContains($subject->id, $related->pluck('id')->all());
    }

    public function test_an_inactive_curated_product_is_not_related(): void
    {
        $subject = $this->product('Subject');
        $hidden = Product::factory()->inactive()->create(['name' => 'Hidden']);
        $subject->relatedProducts()->attach($hidden->id, ['sort_order' => 0]);

        $this->assertCount(0, $this->products->relatedFor($subject, 4));
    }

    private function product(string $name, ?Category $category = null): Product
    {
        $product = Product::factory()->create([
            'name' => $name,
            ...($category instanceof Category ? ['category_id' => $category->id] : []),
        ]);

        ProductVariant::factory()->create(['product_id' => $product->id]);

        return $product;
    }

    private function productWithGallery(string $name, Category $category): Product
    {
        $product = $this->product($name, $category);

        // Inserted out of order on purpose: sort_order must decide, not id.
        ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => 'secondary.jpg',
            'sort_order' => 5,
        ]);
        ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => 'primary.jpg',
            'sort_order' => 0,
        ]);

        return $product;
    }
}
