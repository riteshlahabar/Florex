<?php

declare(strict_types=1);

namespace Florex\Admin\Contracts;

use Florex\Admin\Data\NavItem;

/**
 * The sub-menu of a sidebar item whose entries come from data rather than
 * from config - the settings groups, say. Named in `config/admin-nav.php` as
 * the item's `children`; AdminNavigation resolves it from the container only
 * after the admin's ability for the parent item has been checked.
 */
interface NavChildren
{
    /**
     * @return array<int, NavItem>
     */
    public function children(): array;
}
