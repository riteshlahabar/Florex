<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use Florex\Content\Models\Banner;
use Illuminate\Database\Eloquent\Collection;

/**
 * The slides of a banner slider section, for the storefront and the API.
 * Read live, one small query per slider: the section list itself is cached.
 */
class BannerRepository
{
    /**
     * @return Collection<int, Banner>
     */
    public function forSection(int $sectionId): Collection
    {
        return Banner::query()
            ->where('home_section_id', $sectionId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
