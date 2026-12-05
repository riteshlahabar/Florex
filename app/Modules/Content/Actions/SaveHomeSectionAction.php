<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\HomeSectionAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;

/**
 * Adds, edits or reorders a homepage section, and clears the cached list the
 * homepage and the app's home screen are both built from.
 */
class SaveHomeSectionAction
{
    public function __construct(
        private readonly HomeSectionAdminRepository $sections,
        private readonly HomeSectionRepository $published,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?HomeSection $section, array $attributes): HomeSection
    {
        $saved = $this->sections->save($section, $attributes);
        $this->published->forget();

        return $saved;
    }
}
