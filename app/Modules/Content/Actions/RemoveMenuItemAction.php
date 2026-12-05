<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\MenuItem;
use Florex\Content\Repositories\Admin\MenuAdminRepository;
use Florex\Content\Repositories\MenuRepository;

/**
 * Removes a menu item and clears that menu's cached copy.
 */
class RemoveMenuItemAction
{
    public function __construct(
        private readonly MenuAdminRepository $menus,
        private readonly MenuRepository $published,
    ) {}

    public function handle(MenuItem $item): void
    {
        $location = $item->menu->location;
        $this->menus->deleteItem($item);
        $this->published->forget($location);
    }
}
