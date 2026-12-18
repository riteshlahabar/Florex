<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Illuminate\Support\Facades\File;
use Tests\Feature\DomainTestCase;

/**
 * The banner slider as both clients get it: the section's own banners in
 * order with its title and subtitle, and the seconds per slide - as the
 * storefront's autoplay interval and as `config.seconds_per_slide` in the API,
 * under the field names the app already reads.
 */
class HomeSliderClientsTest extends DomainTestCase
{
    public function test_the_storefront_shows_the_banners_in_order_with_the_autoplay_interval(): void
    {
        $this->slider(8);

        $html = (string) $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('data-autoplay-ms="8000"', $html);
        $this->assertLessThan(strpos($html, 'uploads/banners/two.jpg'), strpos($html, 'uploads/banners/one.jpg'));
        $this->assertStringContainsString('<h1>Spring flowers</h1>', $html);
        $this->assertStringContainsString('Fresh from Nashik', $html);
        $this->assertStringContainsString('Own heading', $html, 'A moved-in banner keeps its own text.');
        $this->assertSame(2, substr_count($html, 'aria-label="Show slide'));
    }

    public function test_the_slider_script_respects_reduced_motion(): void
    {
        $script = File::get(resource_path('js/storefront/hero-slider.js'));

        $this->assertStringContainsString('prefers-reduced-motion: reduce', $script);
        $this->assertStringContainsString('dataset.autoplayMs', $script);
    }

    public function test_the_api_returns_the_banner_urls_in_order_and_the_seconds(): void
    {
        $this->slider(12);

        $section = collect($this->getJson('/api/v1/content/home')->assertOk()->json('data'))->firstWhere('type', 'hero_slider');

        $this->assertSame(12, $section['config']['seconds_per_slide']);
        $this->assertArrayNotHasKey('banner_ids', $section['config']);
        $this->assertSame([asset('uploads/banners/one.jpg'), asset('uploads/banners/two.jpg')], array_column($section['items'], 'image'));
        $this->assertSame(['id', 'title', 'subtitle', 'image', 'mobile_image', 'cta_text', 'cta_link'], array_keys($section['items'][0]));
        $this->assertSame('Own heading', $section['items'][0]['title']);
        $this->assertSame('Spring flowers', $section['items'][1]['title'], 'An uploaded slide carries the section title.');
        $this->assertSame('Fresh from Nashik', $section['items'][1]['subtitle']);
    }

    public function test_the_why_us_badges_type_is_not_served(): void
    {
        $this->slider(5);

        $types = array_column($this->getJson('/api/v1/content/home')->assertOk()->json('data'), 'type');

        $this->assertNotContains('usp_badges', $types);
    }

    private function slider(int $seconds): HomeSection
    {
        $section = HomeSection::query()->create([
            'type' => HomeSectionType::HeroSlider, 'title' => 'Spring flowers', 'subtitle' => 'Fresh from Nashik',
            'config' => ['seconds_per_slide' => $seconds], 'sort_order' => 0, 'is_active' => true,
        ]);
        Banner::query()->create(['home_section_id' => $section->id, 'image' => 'uploads/banners/two.jpg', 'sort_order' => 1]);
        Banner::query()->create(['home_section_id' => $section->id, 'image' => 'uploads/banners/one.jpg', 'sort_order' => 0, 'title' => 'Own heading']);

        return $section;
    }
}
