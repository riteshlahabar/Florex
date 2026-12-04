<?php

declare(strict_types=1);

namespace Florex\Offers\Database\Seeders;

use Florex\Catalog\Models\Category;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Models\Offer;
use Illuminate\Database\Seeder;

/**
 * The prototype coupon and the three offer collections from its Offers page.
 *
 * An offer collection is display only - it curates products, it grants no
 * discount. Discounts come from coupons.
 */
class OffersSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::query()->updateOrCreate(
            ['code' => 'FLOREX10'],
            [
                'description' => '10% off your flower order',
                'type' => CouponType::Percent,
                'value' => 10,
                'min_order_paise' => 50000,
                'max_discount_paise' => 25000,
                'usage_limit' => null,
                'per_user_limit' => 5,
                'starts_at' => null,
                'ends_at' => null,
                'is_active' => true,
            ],
        );

        $categories = Category::query()->pluck('id', 'slug');

        foreach ($this->offers($categories->all()) as $index => $offer) {
            Offer::query()->updateOrCreate(
                ['slug' => $offer['slug']],
                [...$offer, 'sort_order' => $index, 'is_active' => true],
            );
        }
    }

    /**
     * @param  array<string, int>  $categories
     * @return array<int, array<string, mixed>>
     */
    private function offers(array $categories): array
    {
        return [
            [
                'title' => 'Classic Roses',
                'slug' => 'classic-roses',
                'banner' => 'images/florex/red-rose-bouquet.webp',
                'description' => 'Beautiful roses for thoughtful gestures and celebrations.',
                'selection_type' => OfferSelectionType::Category,
                'selection_config' => ['category_ids' => [$categories['roses']]],
            ],
            [
                'title' => 'Celebration Bouquets',
                'slug' => 'celebration-bouquets',
                'banner' => 'images/florex/mixed-celebration-bouquet.webp',
                'description' => 'Colourful arrangements for birthdays and special moments.',
                'selection_type' => OfferSelectionType::Category,
                'selection_config' => ['category_ids' => [$categories['bouquets']]],
            ],
            [
                'title' => 'Seasonal Flowers',
                'slug' => 'seasonal-flowers',
                'banner' => 'images/florex/pink-tulip.webp',
                'description' => 'Discover distinctive blooms and fresh seasonal selections.',
                'selection_type' => OfferSelectionType::Category,
                'selection_config' => ['category_ids' => [$categories['exotic-seasonal']]],
            ],
        ];
    }
}
