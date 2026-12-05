<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use Florex\Content\Models\Banner;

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
