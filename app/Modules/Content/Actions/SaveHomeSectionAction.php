<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Images\ImageStore;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\HomeSectionAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Florex\Content\Support\HomeSectionFields;
use Illuminate\Http\UploadedFile;

/**
 * Adds, edits or reorders a homepage section, and clears the cached list the
 * homepage and the app's home screen are both built from.
 */
class SaveHomeSectionAction
{
    public function __construct(
        private readonly HomeSectionAdminRepository $sections,
        private readonly HomeSectionRepository $published,
        private readonly ImageStore $images,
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
    public function handle(?HomeSection $section, array $attributes, array $imageUploads = [], array $removeImages = []): HomeSection
    {
        $current = (array) ($section?->config ?? []);
        $replaced = [];

        if (isset($attributes['config']) && isset($attributes['type'])) {
            foreach (HomeSectionFields::for($attributes['type']) as $field => [, $kind]) {
                if ($kind !== 'image') {
                    continue;
                }

                $old = $current[$field] ?? null;
                // A path given in the config itself (a sheet import) wins over
                // the saved one; the form posts none, so the saved one stays.
                $given = $attributes['config'][$field] ?? null;
                $new = $this->images->resolve($imageUploads[$field] ?? null, (bool) ($removeImages[$field] ?? false), $given ?: $old, 'home');
                $attributes['config'][$field] = $new;

                if ($old !== null && $new !== $old) {
                    $replaced[] = $old;
                }
            }
        }

        $saved = $this->sections->save($section, $attributes);
        $this->published->forget();

        foreach ($replaced as $path) {
            $this->images->deleteIfUnused($path);
        }

        return $saved;
    }
}
