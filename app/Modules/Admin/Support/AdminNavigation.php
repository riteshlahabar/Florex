<?php

declare(strict_types=1);

namespace Florex\Admin\Support;

use Florex\Admin\Contracts\NavChildren;
use Florex\Admin\Data\NavItem;
use Florex\Admin\Data\NavSection;
use Florex\Admin\Models\AdminUser;
use Illuminate\Support\Facades\Route;

/**
 * Builds the sidebar for one signed-in admin.
 *
 * The only reader of `config/admin-nav.php`. Three rules, in this order:
 *
 * 1. An item whose ability the admin does not hold is **not rendered**. The
 *    route already refuses them (`admin.can:`), so showing the link would only
 *    offer staff a 403 - and a link that 403s reads as a broken panel.
 * 2. An item whose route is not registered is **skipped**, so this config can
 *    name next week's screen without taking the whole panel down with a
 *    RouteNotFoundException. AdminNavigationTest asserts every named route
 *    exists, so the skip cannot quietly swallow a typo.
 * 3. A section with nothing left in it is dropped, rather than rendered as a
 *    heading with no links under it.
 */
class AdminNavigation
{
    public function __construct(private readonly NavigationBadges $badges) {}

    /**
     * @return array<int, NavSection>
     */
    public function sections(?AdminUser $admin): array
    {
        if (! $admin instanceof AdminUser) {
            return [];
        }

        $sections = [];

        /** @var array<int, array{label: ?string, items: array<int, array<string, mixed>>}> $configured */
        $configured = config('admin-nav', []);

        foreach ($configured as $section) {
            $items = $this->itemsFor($admin, $section['items'] ?? []);

            if ($items !== []) {
                $sections[] = new NavSection($section['label'] ?? null, $items);
            }
        }

        return $sections;
    }

    /**
     * The first page in the sidebar this admin may open, or null when there is
     * none. Counts no badges.
     */
    public function firstUrl(AdminUser $admin): ?string
    {
        foreach (config('admin-nav', []) as $section) {
            foreach ($section['items'] ?? [] as $item) {
                if ($this->mayOpen($admin, $item)) {
                    return route((string) $item['route']);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function mayOpen(AdminUser $admin, array $item): bool
    {
        return $admin->can((string) ($item['ability'] ?? '')) && Route::has((string) ($item['route'] ?? ''));
    }

    /**
     * @param  array<int, array<string, mixed>>  $configured
     * @return array<int, NavItem>
     */
    private function itemsFor(AdminUser $admin, array $configured): array
    {
        $items = [];

        foreach ($configured as $item) {
            $route = (string) ($item['route'] ?? '');

            if (! $this->mayOpen($admin, $item)) {
                continue;
            }

            $items[] = new NavItem(
                label: (string) $item['label'],
                url: route($route),
                isActive: $this->isActive($item['active'] ?? [$route]),
                badge: isset($item['badge']) ? $this->badges->count((string) $item['badge']) : null,
                icon: (string) ($item['icon'] ?? 'file'),
                children: $this->childrenOf($item),
            );
        }

        return $items;
    }

    /**
     * A sub-menu from the class the item names. Reached only after the
     * parent's ability check, so a child is never shown to an admin the parent
     * route would refuse.
     *
     * @param  array<string, mixed>  $item
     * @return array<int, NavItem>
     */
    private function childrenOf(array $item): array
    {
        $class = $item['children'] ?? null;

        if (! is_string($class) || ! is_subclass_of($class, NavChildren::class)) {
            return [];
        }

        return app($class)->children();
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function isActive(array $patterns): bool
    {
        return $patterns !== [] && request()->routeIs(...$patterns);
    }
}
