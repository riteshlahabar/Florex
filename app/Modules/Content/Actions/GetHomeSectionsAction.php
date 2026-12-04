<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\HomeSectionRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The ordered home page composition, for Blade and for the Flutter home screen -
 * both render from this, so the app is admin-driven too.
 */
class GetHomeSectionsAction
{
    public function __construct(private readonly HomeSectionRepository $sections) {}

    /**
     * @return Collection<int, HomeSection>
     */
    public function handle(): Collection
    {
        return $this->sections->activeOrdered();
    }
}
