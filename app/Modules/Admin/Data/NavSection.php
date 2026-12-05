<?php

declare(strict_types=1);

namespace Florex\Admin\Data;

/**
 * A labelled group of sidebar links.
 *
 * A section with no visible items is dropped by AdminNavigation rather than
 * rendered empty - a content editor should not see a "Delivery" heading with
 * nothing under it, which reads as a broken panel rather than as a boundary.
 */
final readonly class NavSection
{
    /**
     * @param  array<int, NavItem>  $items
     */
    public function __construct(
        public ?string $label,
        public array $items,
    ) {}
}
