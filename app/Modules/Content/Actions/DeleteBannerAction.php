<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Images\ImageStore;
use Florex\Content\Models\Banner;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a banner and its image files.
 *
 * Refused while a homepage section lists the banner by id - the admin is told
 * to take it out of that section first, or switch the banner off instead.
 * Image files are removed only when no other record uses them.
 */
class DeleteBannerAction
{
    public function __construct(
        private readonly BannerAdminRepository $banners,
        private readonly HomeSectionRepository $sections,
        private readonly ImageStore $images,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Banner $banner): void
    {
        $uses = $this->banners->sectionsUsing($banner);

        if ($uses > 0) {
            throw ValidationException::withMessages([
                'banner' => sprintf(
                    '%s is chosen in %d homepage %s. Remove it there first, or switch the banner off instead.',
                    $banner->title,
                    $uses,
                    $uses === 1 ? 'section' : 'sections',
                ),
            ]);
        }

        $files = [$banner->image, $banner->mobile_image];

        $banner->delete();
        $this->sections->forget();

        foreach ($files as $path) {
            $this->images->deleteIfUnused($path);
        }
    }
}
