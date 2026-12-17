<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use Florex\Content\Models\Banner;
use Illuminate\Support\Facades\DB;

/**
 * @extends SimpleTableSource<Banner>
 */
class BannerAdminRepository extends SimpleTableSource
{
    public function findByTitle(string $title): ?Banner
    {
        return Banner::query()->where('title', $title)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    /**
     * Homepage sections that list this banner by id - each one would quietly
     * lose a slide if the banner were deleted.
     */
    public function sectionsUsing(Banner $banner): int
    {
        $uses = 0;

        foreach (DB::table('home_sections')->whereNotNull('config')->pluck('config') as $json) {
            $ids = (array) (json_decode((string) $json, true)['banner_ids'] ?? []);
            $uses += in_array((int) $banner->id, array_map('intval', $ids), true) ? 1 : 0;
        }

        return $uses;
    }

    public function save(?Banner $banner, array $attributes): Banner
    {
        $banner ??= new Banner;
        $banner->fill($attributes)->save();

        return $banner->refresh();
    }

    /**
     * @return array<int, string> id => title, for the hero slider picker
     */
    public function options(): array
    {
        return Banner::query()->orderBy('sort_order')->orderBy('id')->pluck('title', 'id')->all();
    }

    protected function model(): string
    {
        return Banner::class;
    }

    protected function searchColumns(): array
    {
        return ['title', 'subtitle'];
    }
}
