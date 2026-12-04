<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use Florex\Content\Models\Banner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The hero slider. Banners carry an optional live window, so unlike the other
 * content reads this one is NOT cached forever - a banner scheduled to start at
 * noon has to actually appear at noon.
 */
class BannerRepository
{
    /**
     * Active banners whose schedule covers now. A null start or end means
     * "no bound", so an unscheduled banner is always live.
     *
     * @return Collection<int, Banner>
     */
    public function activeForSlider(): Collection
    {
        $now = Carbon::now();

        return Banner::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->whereNull('starts_at')
                ->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $query) => $query
                ->whereNull('ends_at')
                ->orWhere('ends_at', '>=', $now))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
