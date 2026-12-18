<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Images\ImageStore;
use Florex\Content\Data\SectionChildren;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\HomeSectionAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Florex\Content\Support\HomeSectionFields;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Adds, edits or switches a homepage section, and clears the cached list the
 * homepage and the app's home screen are both built from.
 *
 * A new section goes last unless an order is given (a sheet import). A banner
 * slider's slides (SyncSectionBannersAction) and the FAQ block's questions
 * (SyncFaqsAction) are saved in the same transaction, so a refused list
 * leaves everything as it was.
 */
class SaveHomeSectionAction
{
    public function __construct(
        private readonly HomeSectionAdminRepository $sections,
        private readonly HomeSectionRepository $published,
        private readonly ImageStore $images,
        private readonly SyncSectionBannersAction $banners,
        private readonly SyncFaqsAction $faqs,
    ) {}

    /**
     * Image fields in the config are uploaded on the section form. An upload
     * replaces the field's image, a removal clears it, otherwise the saved one
     * is kept; replaced files are deleted when nothing else uses them.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, UploadedFile>  $imageUploads  keyed by config field
     * @param  array<string, bool>  $removeImages  keyed by config field
     */
    public function handle(
        ?HomeSection $section,
        array $attributes,
        array $imageUploads = [],
        array $removeImages = [],
        ?SectionChildren $children = null,
    ): HomeSection {
        $replaced = [];
        $children ??= new SectionChildren;

        $saved = DB::transaction(function () use ($section, $attributes, $imageUploads, $removeImages, $children, &$replaced): HomeSection {
            if (isset($attributes['config'], $attributes['type'])) {
                [$attributes['config'], $replaced] = $this->withImages($section, $attributes, $imageUploads, $removeImages);
            }

            if ($section === null && ! isset($attributes['sort_order'])) {
                $attributes['sort_order'] = $this->sections->nextOrder();
            }

            $saved = $this->sections->save($section, $attributes);

            if ($saved->type === HomeSectionType::HeroSlider) {
                $this->banners->handle($saved, $children->keepBannerIds, $children->bannerUploads, $children->bannerTexts, $children->newBannerTexts, $children->bannerMobiles);
            }

            if ($saved->type === HomeSectionType::FaqList && $children->faqs !== null) {
                $this->faqs->handle($children->faqs);
            }

            return $saved;
        });

        $this->published->forget();

        foreach ($replaced as $path) {
            $this->images->deleteIfUnused($path);
        }

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, UploadedFile>  $uploads
     * @param  array<string, bool>  $removals
     * @return array{0: array<string, mixed>, 1: array<int, string>} the config, and the paths it dropped
     */
    private function withImages(?HomeSection $section, array $attributes, array $uploads, array $removals): array
    {
        $current = (array) ($section?->config ?? []);
        $config = $attributes['config'];
        $replaced = [];

        foreach (HomeSectionFields::for($attributes['type']) as $field => [, $kind]) {
            if ($kind !== 'image') {
                continue;
            }

            $old = $current[$field] ?? null;
            // A path given in the config itself (a sheet import) wins over
            // the saved one; the form posts none, so the saved one stays.
            $given = $config[$field] ?? null;
            $new = $this->images->resolve($uploads[$field] ?? null, (bool) ($removals[$field] ?? false), $given ?: $old, 'home');
            $config[$field] = $new;

            if ($old !== null && $new !== $old) {
                $replaced[] = $old;
            }
        }

        return [$config, $replaced];
    }
}
