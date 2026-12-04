<?php

declare(strict_types=1);

namespace Florex\Catalog\Database\Seeders;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Illuminate\Database\Seeder;

/**
 * The prototype categories and the shop colour filter options.
 */
class CatalogTaxonomySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->categories() as $index => [$name, $slug, $description, $image]) {
            Category::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'image' => $image,
                    'sort_order' => $index,
                    'show_in_menu' => true,
                    'is_active' => true,
                    'meta_title' => $name.' | FLOREX',
                    'meta_description' => $description,
                ],
            );
        }

        foreach ($this->colours() as $index => [$name, $slug, $hex]) {
            Colour::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'hex' => $hex, 'sort_order' => $index, 'is_active' => true],
            );
        }
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private function categories(): array
    {
        return [
            ['Roses', 'roses', 'Classic favourites for thoughtful gestures and celebrations.', 'images/florex/red-rose-bouquet.webp'],
            ['Bouquets', 'bouquets', 'Beautifully arranged flowers for birthdays and special moments.', 'images/florex/mixed-celebration-bouquet.webp'],
            ['Garlands', 'garlands', 'Hand-strung garlands made for traditions and rituals.', 'images/florex/marigold-garland.webp'],
            ['Lilies', 'lilies', 'Elegant blooms with a graceful presence.', 'images/florex/pink-lilies.webp'],
            ['Marigold', 'marigold', 'Bright and vibrant flowers for festive days.', 'images/florex/marigold-flowers.webp'],
            ['Loose Flowers', 'loose-flowers', 'Fresh loose flowers by the pack for pujas and decor.', 'images/florex/white-gerbera.webp'],
            ['Exotic & Seasonal', 'exotic-seasonal', 'Distinctive blooms and fresh seasonal selections.', 'images/florex/pink-tulip.webp'],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function colours(): array
    {
        return [
            ['Red', 'red', '#c62828'],
            ['Pink', 'pink', '#e91e63'],
            ['White', 'white', '#fafafa'],
            ['Yellow', 'yellow', '#f9a825'],
            ['Mixed', 'mixed', '#8e24aa'],
        ];
    }
}
