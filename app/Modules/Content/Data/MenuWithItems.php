<?php

declare(strict_types=1);

namespace Florex\Content\Data;

use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\MenuItem;
use Illuminate\Database\Eloquent\Collection;

/**
 * A menu's admin-editable name together with its items.
 *
 * The footer renders three columns whose headings are the menu names - "My
 * Account", "Explore", "Customer Service" - and those are content, not code.
 * Returning items alone would force the headings to be hardcoded in Blade,
 * which breaks the no-hardcoded-copy rule.
 */
final readonly class MenuWithItems
{
    /**
     * @param  Collection<int, MenuItem>  $items  top-level items, children loaded
     */
    public function __construct(
        public MenuLocation $location,
        public string $name,
        public Collection $items,
    ) {}

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }
}
