<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Images\ImageStore;
use Florex\Content\Data\BannerMobileImages;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * A banner slider's slides after a save: the kept ones in the order given,
 * then the new uploads, each with its own title, subtitle and button
 * (`$texts` by saved banner id, `$newTexts` in upload order; a saved banner
 * not in `$texts` keeps its text) and optional phone image (`$mobiles`: a
 * new file replaces a saved banner's, a removal clears it, otherwise it
 * stays; a new upload can bring its own). **At most MAX per section**, checked
 * before any file is stored.
 *
 * `$keepIds` null leaves the saved slides as they are (new ones go after
 * them); a list keeps exactly those, in that order, and removes the rest. Ids
 * of another section's slides are ignored, never moved. A removed file is
 * deleted after the commit, and only if nothing else still uses it.
 *
 * Call inside the section save's transaction (SaveHomeSectionAction).
 */
class SyncSectionBannersAction
{
    public const int MAX = 10;

    public function __construct(
        private readonly ImageStore $images,
        private readonly BannerAdminRepository $banners,
    ) {}

    /**
     * @param  array<int, int>|null  $keepIds
     * @param  array<int, UploadedFile>  $uploads
     * @param  array<int, array<string, string|null>>  $texts
     * @param  array<int, array<string, string|null>>  $newTexts
     *
     * @throws ValidationException
     */
    public function handle(
        HomeSection $section,
        ?array $keepIds,
        array $uploads,
        array $texts = [],
        array $newTexts = [],
        BannerMobileImages $mobiles = new BannerMobileImages,
    ): void {
        if ($keepIds === null && $uploads === [] && $texts === [] && $mobiles->isEmpty()) {
            return;
        }

        $saved = $this->banners->forSection($section)->keyBy('id');
        $kept = $keepIds === null
            ? $saved->values()
            : collect(array_unique($keepIds))->map(fn (int $id): ?Banner => $saved->get($id))->filter()->values();

        if ($kept->count() + count($uploads) > self::MAX) {
            throw ValidationException::withMessages(['banner_files' => self::tooMany()]);
        }

        $removed = $saved->except($kept->pluck('id')->all());
        $this->banners->delete($section, $removed->pluck('id')->all());

        $replaced = [];
        $kept->each(function (Banner $banner, int $index) use ($texts, $mobiles, &$replaced): void {
            $old = $banner->mobile_image;
            $mobile = $this->images->resolve($mobiles->uploadFor($banner->id), $mobiles->removes($banner->id), $old, 'banners');
            if ($old !== null && $mobile !== $old) {
                $replaced[] = $old;
            }
            $this->banners->update($banner, $index, $texts[$banner->id] ?? null, $mobile);
        });

        foreach (array_values($uploads) as $offset => $file) {
            $mobile = $mobiles->newUploadAt($offset);
            $this->banners->add(
                $section, $this->images->store($file, 'banners'), $kept->count() + $offset, $newTexts[$offset] ?? [],
                $mobile === null ? null : $this->images->store($mobile, 'banners'),
            );
        }

        $removed->each(function (Banner $banner) use (&$replaced): void {
            $replaced[] = $banner->image;
            $replaced[] = $banner->mobile_image;
        });
        foreach ($replaced as $path) {
            $this->images->deleteIfUnused($path);
        }
    }

    public static function tooMany(): string
    {
        return 'A banner slider can have at most '.self::MAX.' banners. Remove some before adding more.';
    }
}
