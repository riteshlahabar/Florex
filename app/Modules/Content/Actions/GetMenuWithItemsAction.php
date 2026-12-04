<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Data\MenuWithItems;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Repositories\MenuRepository;

/**
 * A menu's name and its items together, for the footer columns whose headings
 * are the menu names.
 *
 * Returns null when the location has no menu configured, so a caller can skip
 * the whole column rather than render a heading over nothing. Use
 * GetMenuAction when only the items are needed, as the header does.
 */
class GetMenuWithItemsAction
{
    public function __construct(private readonly MenuRepository $menus) {}

    public function handle(MenuLocation $location): ?MenuWithItems
    {
        $menu = $this->menus->findByLocation($location);

        if ($menu === null) {
            return null;
        }

        return new MenuWithItems(
            location: $location,
            name: $menu->name,
            items: $this->menus->byLocation($location),
        );
    }
}
