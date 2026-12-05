<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Banner;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;

/**
 * Adds or edits a hero banner.
 *
 * Banners themselves are read live (they carry a schedule), but the home
 * sections that list them are cached, so that cache is cleared too.
 */
class SaveBannerAction
{
    public function __construct(
        private readonly BannerAdminRepository $banners,
        private readonly HomeSectionRepository $sections,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?Banner $banner, array $attributes): Banner
    {
        $saved = $this->banners->save($banner, $attributes);
        $this->sections->forget();

        return $saved;
    }
}
