<?php

declare(strict_types=1);

namespace Florex\Catalog\Database\Seeders;

use Florex\Catalog\Actions\MoveStockAction;
use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The prototype catalogue: the same nine products, prices and photographs the
 * client signed off, so a fresh install renders like FLOREX.zip.
 *
 * Prices live on the variant and are integer paise - the prototype ₹795 is
 * 79500 here. Real catalogue data replaces these rows when the client supplies
 * it; nothing in the code depends on them.
 */
class CatalogProductsSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'slug');
        $colours = Colour::query()->pluck('id', 'slug');

        foreach ($this->products() as $index => $data) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'category_id' => $categories[$data['category']],
                    'name' => $data['name'],
                    'sku' => $data['sku'],
                    'short_description' => Str::limit(Str::finish(Str::before($data['description'], '. '), '.'), 200),
                    'description' => $data['description'],
                    'care_instructions' => $data['care'] ?? null,
                    'contains' => $data['contains'] ?? null,
                    'is_featured' => $data['featured'] ?? false,
                    'is_active' => true,
                    'rating_avg' => $data['rating_avg'] ?? 0,
                    'rating_count' => $data['rating_count'] ?? 0,
                    'sort_order' => $index,
                    'meta_title' => $data['name'].' | FLOREX',
                    'meta_description' => $data['description'],
                ],
            );

            $this->syncVariants($product, $data['variants']);
            $this->syncImages($product, $data['images']);

            $product->colours()->sync(
                array_map(fn (string $slug): int => $colours[$slug], $data['colours'])
            );
        }

        $this->syncRelated();
    }

    /**
     * @param  array<int, array{name: string, sku: string, price: int, mrp: int|null, default?: bool}>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        foreach ($variants as $index => $variant) {
            $row = $product->variants()->updateOrCreate(
                ['sku' => $variant['sku']],
                [
                    'name' => $variant['name'],
                    'price_paise' => $variant['price'],
                    'mrp_paise' => $variant['mrp'],
                    'is_default' => $variant['default'] ?? false,
                    'is_active' => true,
                    'sort_order' => $index,
                ],
            );

            // A fresh install starts with sellable stock; a re-run never
            // overwrites a count an admin has since entered.
            if ($row->wasRecentlyCreated) {
                app(MoveStockAction::class)->handle([new StockChange($row, StockMovementType::Opening, 50, 0, 'Starting stock')]);
            }
        }
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $images
     */
    private function syncImages(Product $product, array $images): void
    {
        foreach ($images as $index => [$path, $alt]) {
            // The first photo is the main desktop image; the rest the gallery.
            $product->allImages()->updateOrCreate(
                ['path' => $path],
                [
                    'alt' => $alt,
                    'sort_order' => $index,
                    'kind' => $index === 0 ? ProductImageKind::MainDesktop : ProductImageKind::GalleryDesktop,
                ],
            );
        }
    }

    /**
     * The prototype "You may also like" picks for the flagship product.
     */
    private function syncRelated(): void
    {
        $flagship = Product::query()->where('slug', '10-red-roses-bouquet')->first();

        if ($flagship === null) {
            return;
        }

        $relatedIds = Product::query()
            ->whereIn('slug', [
                'blush-pink-rose-bunch',
                'pastel-celebration-bouquet',
                'fresh-marigold-pack',
                'elegant-white-lily',
            ])
            ->pluck('id')
            ->all();

        $flagship->relatedProducts()->sync(
            array_combine(
                $relatedIds,
                array_map(fn (int $index): array => ['sort_order' => $index], array_keys($relatedIds)),
            )
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function products(): array
    {
        return [
            [
                'name' => '10 Red Roses Bouquet',
                'slug' => '10-red-roses-bouquet',
                'sku' => 'FLO-ROSE-010',
                'category' => 'roses',
                'description' => 'A beautiful hand-arranged bouquet of fresh red roses, wrapped in elegant blush pink paper. '
                    .'Carefully arranged to convey your deepest emotions, adding a touch of love and grace to every special moment.',
                'care' => "Trim stems diagonally before placing in water.\n"
                    ."Use a clean vase and refresh water regularly.\n"
                    .'Keep away from direct sunlight and heat sources.',
                'contains' => [
                    'Fresh bunch of 10 red roses',
                    'Light pink non-woven wrapping paper',
                    'Decorative ribbon and floral arrangement',
                ],
                'featured' => true,
                'rating_avg' => 4.9,
                'rating_count' => 1651,
                'colours' => ['red'],
                'images' => [
                    ['images/florex/red-rose-bouquet.webp', '10 red roses hand-arranged bouquet'],
                    ['images/florex/pink-rose-bouquet.webp', 'Red roses wrapped in blush pink paper'],
                ],
                'variants' => [
                    ['name' => 'Classic', 'sku' => 'FLO-ROSE-010-C', 'price' => 79500, 'mrp' => 109500, 'default' => true],
                    ['name' => 'With Chocolates', 'sku' => 'FLO-ROSE-010-CH', 'price' => 109500, 'mrp' => null],
                    ['name' => 'With Cake', 'sku' => 'FLO-ROSE-010-CK', 'price' => 114500, 'mrp' => null],
                ],
            ],
            [
                'name' => 'Classic Red Rose Bunch',
                'slug' => 'classic-red-rose-bunch',
                'sku' => 'FLO-ROSE-001',
                'category' => 'roses',
                'description' => 'A timeless bunch of fresh red roses for thoughtful gestures and quiet celebrations.',
                'featured' => true,
                'rating_avg' => 4.9,
                'rating_count' => 212,
                'colours' => ['red'],
                'images' => [['images/florex/red-rose-bouquet.webp', 'Classic red rose bunch']],
                'variants' => [
                    ['name' => 'Standard', 'sku' => 'FLO-ROSE-001-S', 'price' => 49900, 'mrp' => 59900, 'default' => true],
                ],
            ],
            [
                'name' => 'Blush Pink Rose Bunch',
                'slug' => 'blush-pink-rose-bunch',
                'sku' => 'FLO-ROSE-002',
                'category' => 'roses',
                'description' => 'Soft pink roses arranged for birthdays, anniversaries and everyday kindness.',
                'featured' => true,
                'rating_avg' => 4.8,
                'rating_count' => 168,
                'colours' => ['pink'],
                'images' => [['images/florex/pink-rose-bouquet.webp', 'Blush pink rose bunch']],
                'variants' => [
                    ['name' => 'Standard', 'sku' => 'FLO-ROSE-002-S', 'price' => 54900, 'mrp' => 64900, 'default' => true],
                ],
            ],
            [
                'name' => 'Pastel Celebration Bouquet',
                'slug' => 'pastel-celebration-bouquet',
                'sku' => 'FLO-BOUQ-003',
                'category' => 'bouquets',
                'description' => 'A colourful mixed arrangement made to turn an ordinary day into a celebration.',
                'featured' => true,
                'rating_avg' => 4.9,
                'rating_count' => 94,
                'colours' => ['mixed', 'pink'],
                'images' => [['images/florex/mixed-celebration-bouquet.webp', 'Pastel celebration bouquet']],
                'variants' => [
                    ['name' => 'Standard', 'sku' => 'FLO-BOUQ-003-S', 'price' => 129900, 'mrp' => 149900, 'default' => true],
                ],
            ],
            [
                'name' => 'Elegant White Lily',
                'slug' => 'elegant-white-lily',
                'sku' => 'FLO-LILY-004',
                'category' => 'lilies',
                'description' => 'Graceful lily stems with a gentle fragrance, elegant on their own or in a vase.',
                'rating_avg' => 4.9,
                'rating_count' => 76,
                'colours' => ['white', 'pink'],
                'images' => [['images/florex/pink-lilies.webp', 'Elegant lily stems']],
                'variants' => [
                    ['name' => 'Standard', 'sku' => 'FLO-LILY-004-S', 'price' => 69900, 'mrp' => 79900, 'default' => true],
                ],
            ],
            [
                'name' => 'Traditional Mogra Garland',
                'slug' => 'traditional-mogra-garland',
                'sku' => 'FLO-GARL-005',
                'category' => 'garlands',
                'description' => 'A hand-strung garland made for pujas, rituals and traditional occasions.',
                'rating_avg' => 4.8,
                'rating_count' => 142,
                'colours' => ['white'],
                'images' => [['images/florex/marigold-garland.webp', 'Traditional hand-strung garland']],
                'variants' => [
                    ['name' => 'Standard', 'sku' => 'FLO-GARL-005-S', 'price' => 25000, 'mrp' => 30000, 'default' => true],
                ],
            ],
            [
                'name' => 'Fresh Marigold Pack',
                'slug' => 'fresh-marigold-pack',
                'sku' => 'FLO-MARI-006',
                'category' => 'marigold',
                'description' => 'Bright marigold flowers by the pack, for festive decor and daily offerings.',
                'rating_avg' => 4.7,
                'rating_count' => 205,
                'colours' => ['yellow'],
                'images' => [['images/florex/marigold-flowers.webp', 'Fresh marigold flowers']],
                'variants' => [
                    ['name' => 'Standard', 'sku' => 'FLO-MARI-006-S', 'price' => 18000, 'mrp' => 22000, 'default' => true],
                ],
            ],
            [
                'name' => 'Mixed Gerbera Bunch',
                'slug' => 'mixed-gerbera-bunch',
                'sku' => 'FLO-GERB-007',
                'category' => 'loose-flowers',
                'description' => 'Cheerful gerberas in a fresh mixed bunch - an easy way to brighten a room.',
                'rating_avg' => 4.7,
                'rating_count' => 88,
                'colours' => ['mixed', 'white'],
                'images' => [['images/florex/white-gerbera.webp', 'Mixed gerbera bunch']],
                'variants' => [
                    ['name' => 'Fresh bunch', 'sku' => 'FLO-GERB-007-F', 'price' => 39900, 'mrp' => 45900, 'default' => true],
                ],
            ],
            [
                'name' => 'Orchid Luxe Arrangement',
                'slug' => 'orchid-luxe-arrangement',
                'sku' => 'FLO-ORCH-008',
                'category' => 'exotic-seasonal',
                'description' => 'An exotic arrangement for occasions that deserve something a little rarer.',
                'rating_avg' => 5.0,
                'rating_count' => 41,
                'colours' => ['pink', 'mixed'],
                'images' => [
                    ['images/florex/pink-tulip.webp', 'Orchid luxe arrangement'],
                    ['images/florex/vase-flower-arrangement.webp', 'Exotic arrangement in a vase'],
                ],
                'variants' => [
                    ['name' => 'Standard', 'sku' => 'FLO-ORCH-008-S', 'price' => 189900, 'mrp' => 219900, 'default' => true],
                ],
            ],
        ];
    }
}
