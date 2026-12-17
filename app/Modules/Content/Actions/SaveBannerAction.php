<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Images\ImageStore;
use Florex\Content\Models\Banner;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Illuminate\Http\UploadedFile;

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
        private readonly ImageStore $images,
    ) {}

    /**
     * Uploaded images replace the current ones; the mobile image can also be
     * removed, which makes the phone fall back to the desktop image. Old files
     * are deleted after the save, only when nothing else still uses them.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        ?Banner $banner,
        array $attributes,
        ?UploadedFile $image = null,
        ?UploadedFile $mobileImage = null,
        bool $removeMobileImage = false,
    ): Banner {
        $old = ['image' => $banner?->image, 'mobile_image' => $banner?->mobile_image];

        if ($image !== null) {
            $attributes['image'] = $this->images->store($image, 'banners');
        }

        if ($mobileImage !== null || $removeMobileImage) {
            $attributes['mobile_image'] = $this->images->resolve($mobileImage, $removeMobileImage, $old['mobile_image'], 'banners');
        }

        $saved = $this->banners->save($banner, $attributes);
        $this->sections->forget();

        foreach ($old as $column => $path) {
            if ($path !== null && $saved->{$column} !== $path) {
                $this->images->deleteIfUnused($path);
            }
        }

        return $saved;
    }
}
