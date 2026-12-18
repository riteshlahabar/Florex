<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\DomainTestCase;

/**
 * 2026_12_18_170000: the banners each hero slider showed move into it, with
 * their images, text and link; banners nothing showed are dropped, and the
 * schedule columns go. 170100: the why-us badges sections are deleted.
 */
class MoveBannersIntoSectionsMigrationTest extends DomainTestCase
{
    public function test_old_banners_move_into_the_sliders_that_showed_them(): void
    {
        $migration = $this->migration();
        $migration->down();

        $now = now();
        $live = $this->oldBanner('Live', 2);
        $first = $this->oldBanner('First', 9);
        $off = $this->oldBanner('Off', 0, ['is_active' => false]);
        $expired = $this->oldBanner('Expired', 1, ['ends_at' => $now->copy()->subDay()]);
        $later = $this->oldBanner('Later', 1, ['starts_at' => $now->copy()->addDay()]);

        $named = $this->oldSection('Named', ['banner_ids' => [$first, $expired, $live], 'autoplay_seconds' => 0]);
        $every = $this->oldSection('Every', ['banner_ids' => [], 'autoplay_seconds' => 45]);
        $grid = DB::table('home_sections')->insertGetId(['type' => 'category_grid', 'title' => 'Tiles', 'config' => '{"columns":6}', 'sort_order' => 3, 'is_active' => true]);

        $migration->up();

        $this->assertFalse(Schema::hasColumns('banners', ['starts_at']));
        $this->assertFalse(Schema::hasColumn('banners', 'is_active'));
        $this->assertSame(['First', 'Live'], $this->titlesOf($named), 'Named ones, in the section\'s order, live only.');
        $this->assertSame(['Live', 'First'], $this->titlesOf($every), 'Every live banner, in banner order (copied).');
        $this->assertSame(0, DB::table('banners')->whereIn('id', [$off, $expired, $later])->count());

        $kept = DB::table('banners')->where('id', $first)->first();
        $this->assertSame('uploads/banners/First.jpg', $kept->image);
        $this->assertSame('/shop/First', $kept->cta_link);
        $this->assertSame('Shop First', $kept->cta_text);

        $this->assertSame(['seconds_per_slide' => 5], $this->config($named), '0 (off) becomes the default.');
        $this->assertSame(['seconds_per_slide' => 30], $this->config($every), 'Clamped to 30.');
        $this->assertSame(['columns' => 6], $this->config($grid));
    }

    public function test_why_us_badges_sections_are_deleted(): void
    {
        $badges = DB::table('home_sections')->insertGetId(['type' => 'usp_badges', 'title' => 'Why FLOREX', 'config' => '{"badges":[]}', 'sort_order' => 1, 'is_active' => true]);
        $text = DB::table('home_sections')->insertGetId(['type' => 'rich_text', 'title' => 'Text', 'config' => '{}', 'sort_order' => 2, 'is_active' => true]);

        (require base_path('app/Modules/Content/Database/Migrations/2026_12_18_170100_remove_usp_badges_home_sections.php'))->up();

        $this->assertFalse(DB::table('home_sections')->where('id', $badges)->exists());
        $this->assertTrue(DB::table('home_sections')->where('id', $text)->exists());
    }

    private function migration(): Migration
    {
        return require base_path('app/Modules/Content/Database/Migrations/2026_12_18_170000_move_banners_into_home_sections.php');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function oldBanner(string $title, int $order, array $extra = []): int
    {
        return DB::table('banners')->insertGetId([
            'title' => $title, 'subtitle' => "About {$title}", 'image' => "uploads/banners/{$title}.jpg",
            'cta_text' => "Shop {$title}", 'cta_link' => "/shop/{$title}", 'sort_order' => $order,
            'is_active' => true, 'starts_at' => null, 'ends_at' => null, ...$extra,
        ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function oldSection(string $title, array $config): int
    {
        return DB::table('home_sections')->insertGetId([
            'type' => 'hero_slider', 'title' => $title, 'config' => json_encode($config), 'sort_order' => 0, 'is_active' => true,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function titlesOf(int $sectionId): array
    {
        return DB::table('banners')->where('home_section_id', $sectionId)->orderBy('sort_order')->orderBy('id')->pluck('title')->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function config(int $sectionId): array
    {
        return json_decode((string) DB::table('home_sections')->where('id', $sectionId)->value('config'), true);
    }
}
