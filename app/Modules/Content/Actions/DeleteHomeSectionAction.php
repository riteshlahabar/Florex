<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Images\ImageStore;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Florex\Content\Repositories\Admin\HomeSectionAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Florex\Content\Support\HomeSectionFields;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes a homepage section with its own banners. Nothing else
 * points at a section, so there is no guard. Image files - the slides and any
 * image in the config - go after the commit, and only when no other record
 * still uses them.
 */
class DeleteHomeSectionAction
{
    public function __construct(
        private readonly HomeSectionAdminRepository $sections,
        private readonly BannerAdminRepository $banners,
        private readonly HomeSectionRepository $published,
        private readonly ImageStore $images,
    ) {}

    public function handle(HomeSection $section): void
    {
        $files = [...$this->banners->imagePaths($section), ...$this->configImages($section)];

        DB::transaction(function () use ($section): void {
            $this->banners->delete($section, $this->banners->forSection($section)->pluck('id')->all());
            $this->sections->delete($section);
        });

        $this->published->forget();

        foreach ($files as $path) {
            $this->images->deleteIfUnused($path);
        }
    }

    /**
     * @return array<int, string>
     */
    private function configImages(HomeSection $section): array
    {
        $paths = [];

        foreach (HomeSectionFields::for($section->type) as $field => [, $kind]) {
            if ($kind === 'image' && is_string($section->config[$field] ?? null)) {
                $paths[] = $section->config[$field];
            }
        }

        return $paths;
    }
}
