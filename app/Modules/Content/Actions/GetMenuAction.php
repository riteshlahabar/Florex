<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\MenuItem;
use Florex\Content\Repositories\MenuRepository;
use Illuminate\Database\Eloquent\Collection;

class GetMenuAction
{
    public function __construct(private readonly MenuRepository $menus) {}

    /**
     * @return Collection<int, MenuItem>
     */
    public function handle(MenuLocation $location): Collection
    {
        return $this->menus->byLocation($location);
    }
}
