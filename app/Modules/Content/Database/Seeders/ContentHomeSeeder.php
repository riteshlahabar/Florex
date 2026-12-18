<?php

declare(strict_types=1);

namespace Florex\Content\Database\Seeders;

use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Illuminate\Database\Seeder;

/**
 * The prototype homepage, expressed as typed orderable sections; the banner
 * slider carries its own banners.
 *
 * Every section here can be retitled, reordered or switched off in admin, and
 * the API serves the same payload - so the Flutter home screen is admin-driven
 * from the same rows.
 */
class ContentHomeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->sections() as $index => $section) {
            $saved = HomeSection::query()->updateOrCreate(
                ['type' => $section['type']->value, 'title' => $section['title']],
                [...$section, 'sort_order' => $index, 'is_active' => true],
            );

            if ($saved->type === HomeSectionType::HeroSlider) {
                $this->seedBanners($saved);
            }
        }
    }

    private function seedBanners(HomeSection $slider): void
    {
        $slides = [
            [
                'title' => 'Natural & Beautiful Flowers Here',
                'subtitle' => 'Bring colour, fragrance and meaning to every occasion with the FLOREX flower collection.',
                'image' => 'images/florex/pink-rose-bouquet.webp',
                'cta_text' => 'SHOP NOW',
                'cta_link' => '/shop',
            ],
            [
                'title' => 'Flowers for Every Occasion',
                'subtitle' => 'Explore beautiful blooms for celebrations, gifting, rituals and thoughtful everyday moments.',
                'image' => 'images/florex/mixed-celebration-bouquet.webp',
                'cta_text' => 'EXPLORE COLLECTION',
                'cta_link' => '/shop',
            ],
            [
                'title' => 'Pre-book Today, Bloom Tomorrow',
                'subtitle' => 'Select an eligible future delivery date and preferred time slot for your flower order.',
                'image' => 'images/florex/red-rose-bouquet.webp',
                'cta_text' => 'DISCOVER MORE',
                'cta_link' => '/delivery',
            ],
        ];

        foreach ($slides as $index => $slide) {
            Banner::query()->updateOrCreate(
                ['home_section_id' => $slider->id, 'title' => $slide['title']],
                [...$slide, 'sort_order' => $index],
            );
        }
    }

    /**
     * @return array<int, array{type: HomeSectionType, title: string|null, subtitle: string|null, config: array<string, mixed>}>
     */
    private function sections(): array
    {
        return [
            [
                'type' => HomeSectionType::HeroSlider,
                'title' => 'Hero slider',
                'subtitle' => null,
                'config' => ['seconds_per_slide' => 6],
            ],
            [
                'type' => HomeSectionType::CategoryGrid,
                'title' => 'Flower Categories',
                'subtitle' => 'Find the flowers you love, all in one place.',
                'config' => ['columns' => 6, 'category_ids' => []],
            ],
            [
                'type' => HomeSectionType::ProductCarousel,
                'title' => 'New Arrival Items',
                'subtitle' => 'Discover the latest additions to the FLOREX collection.',
                'config' => ['selection' => 'newest', 'limit' => 8],
            ],
            [
                'type' => HomeSectionType::ProductCarousel,
                'title' => 'Featured Products',
                'subtitle' => 'Special selections that deserve a place in your day.',
                'config' => ['selection' => 'featured', 'limit' => 8],
            ],
            [
                'type' => HomeSectionType::CtaStrip,
                'title' => 'Make every occasion a little more beautiful.',
                'subtitle' => 'EVERY FLOWER. EVERY MARKET. ONE PLATFORM.',
                'config' => [
                    'text' => 'From everyday blooms to special celebrations, discover a thoughtful flower-shopping experience with FLOREX.',
                    'button_label' => 'DISCOVER FLOREX',
                    'button_link' => '/about',
                    'background_image' => 'images/florex/mixed-celebration-bouquet.webp',
                ],
            ],
            [
                'type' => HomeSectionType::Testimonials,
                'title' => 'What Our Customers Say',
                'subtitle' => 'A few kind words from people who chose FLOREX.',
                'config' => ['selection' => 'auto_by_rating', 'limit' => 3, 'review_ids' => []],
            ],
            [
                'type' => HomeSectionType::FaqList,
                'title' => 'Frequently Asked Questions',
                'subtitle' => 'Quick answers to help you shop with confidence.',
                'config' => [
                    'intro_title' => 'We are here to help your flowers find their way.',
                    'intro_text' => 'Have a question about products, advance booking or delivery? Find useful information here or reach out to our customer support team.',
                    'limit' => 5,
                ],
            ],
        ];
    }
}
