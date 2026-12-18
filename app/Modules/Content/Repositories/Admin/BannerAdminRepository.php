<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Illuminate\Database\Eloquent\Collection;

/**
 * Writes to a banner slider section's own slides. Every query is scoped to
 * the section, so an id from another section is never moved or deleted.
 */
class BannerAdminRepository
{
    /**
     * @return Collection<int, Banner>
     */
    public function forSection(HomeSection $section): Collection
    {
        return Banner::query()->where('home_section_id', $section->id)->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * @param  array<string, string|null>  $text  title, subtitle, cta_text, cta_link
     */
    public function add(HomeSection $section, string $path, int $order, array $text = [], ?string $mobilePath = null): Banner
    {
        return Banner::query()->create([
            ...self::onlyText($text), 'home_section_id' => $section->id, 'image' => $path, 'mobile_image' => $mobilePath, 'sort_order' => $order,
        ]);
    }

    /**
     * Its place and phone image, and its text when given (null leaves the
     * text as it is).
     *
     * @param  array<string, string|null>|null  $text
     */
    public function update(Banner $banner, int $order, ?array $text, ?string $mobilePath): void
    {
        $banner->fill([...($text === null ? [] : self::onlyText($text)), 'mobile_image' => $mobilePath, 'sort_order' => $order]);

        if ($banner->isDirty()) {
            $banner->save();
        }
    }

    /**
     * @param  array<string, string|null>  $text
     * @return array<string, string|null>
     */
    private static function onlyText(array $text): array
    {
        return array_intersect_key($text, array_flip(['title', 'subtitle', 'cta_text', 'cta_link']));
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function delete(HomeSection $section, array $ids): void
    {
        if ($ids !== []) {
            Banner::query()->where('home_section_id', $section->id)->whereIn('id', $ids)->delete();
        }
    }

    /**
     * Every image path the section's slides use, for clean-up after a delete.
     *
     * @return array<int, string>
     */
    public function imagePaths(HomeSection $section): array
    {
        return $this->forSection($section)
            ->flatMap(fn (Banner $banner): array => [$banner->image, $banner->mobile_image])
            ->filter()->unique()->values()->all();
    }
}
