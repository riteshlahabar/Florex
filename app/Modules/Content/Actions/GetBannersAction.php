<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Banner;
use Florex\Content\Repositories\BannerRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * Scheduled banners are resolved against the clock on every call rather than
 * cached, so one that starts at noon appears at noon.
 */
class GetBannersAction
{
    public function __construct(private readonly BannerRepository $banners) {}

    /**
     * @return Collection<int, Banner>
     */
    public function handle(): Collection
    {
        return $this->banners->activeForSlider();
    }
}
