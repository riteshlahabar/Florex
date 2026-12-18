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

    public function add(HomeSection $section, string $path, int $order): Banner
    {
        return Banner::query()->create(['home_section_id' => $section->id, 'image' => $path, 'sort_order' => $order]);
    }

    public function setOrder(Banner $banner, int $order): void
    {
        if ($banner->sort_order !== $order) {
            $banner->forceFill(['sort_order' => $order])->save();
        }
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
