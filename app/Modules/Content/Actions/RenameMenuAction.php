<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Menu;
use Florex\Content\Repositories\Admin\MenuAdminRepository;
use Florex\Content\Repositories\MenuRepository;

/**
 * Renames a menu (its footer column heading) and clears its cached copy.
 */
class RenameMenuAction
{
    public function __construct(
        private readonly MenuAdminRepository $menus,
        private readonly MenuRepository $published,
    ) {}

    public function handle(Menu $menu, string $name): void
    {
        $this->menus->renameMenu($menu, $name);
        $this->published->forget($menu->location);
    }
}
