<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Florex\Content\Repositories\Admin\MenuAdminRepository;
use Florex\Content\Repositories\MenuRepository;

/**
 * Adds, edits or removes a menu item, or renames a menu, and clears that
 * menu's cached copy - the header and footer are rendered on every page
 * from it.
 */
class SaveMenuItemAction
{
    public function __construct(
        private readonly MenuAdminRepository $menus,
        private readonly MenuRepository $published,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?MenuItem $item, array $attributes): MenuItem
    {
        $saved = $this->menus->saveItem($item, $attributes);
        $this->published->forget($saved->menu->location);

        return $saved;
    }

    public function remove(MenuItem $item): void
    {
        $location = $item->menu->location;
        $this->menus->deleteItem($item);
        $this->published->forget($location);
    }

    public function rename(Menu $menu, string $name): void
    {
        $this->menus->renameMenu($menu, $name);
        $this->published->forget($menu->location);
    }
}
