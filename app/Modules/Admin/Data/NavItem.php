<?php

declare(strict_types=1);

namespace Florex\Admin\Data;

/**
 * One sidebar link, already resolved: the admin may see it, its route exists,
 * and its badge (if any) has been counted.
 *
 * The view does no deciding - it prints what it is handed. That is the whole
 * point of building the menu as data: an ability check that lives in a Blade
 * `@if` next to one that lives on the route is two answers to one question.
 */
final readonly class NavItem
{
    public function __construct(
        public string $label,
        public string $url,
        public bool $isActive,
        public ?int $badge = null,
        public string $icon = 'file',
        /** @var array<int, NavItem> a sub-menu; the item itself is then only its toggle */
        public array $children = [],
    ) {}

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    /**
     * A badge is shown only when there is something to act on. Zero waiting
     * orders is not news, and a permanent `0` trains staff to ignore the one
     * number in the panel that matters.
     */
    public function showsBadge(): bool
    {
        return $this->badge !== null && $this->badge > 0;
    }
}
