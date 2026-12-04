<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The nav. Every storefront page renders the header and all three footer
 * columns, so an uncached read would add four queries to every request: each
 * location is cached under its own key and invalidated when an admin saves.
 */
class MenuRepository
{
    public const CACHE_PREFIX = 'content.menu.';

    public const MENU_CACHE_PREFIX = 'content.menu.record.';

    /**
     * Active top-level items for a location, each with its active children.
     *
     * @return Collection<int, MenuItem>
     */
    public function byLocation(MenuLocation $location): Collection
    {
        return ModelCache::rememberTree(
            self::CACHE_PREFIX.$location->value,
            MenuItem::class,
            function () use ($location): Collection {
                $menu = Menu::query()->where('location', $location->value)->first();

                if ($menu === null) {
                    return new Collection;
                }

                // Parents and children in one flat set; ModelCache rebuilds the
                // nesting after the cache read, because relations do not
                // survive hydration.
                return $menu->items()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }
        );
    }

    /**
     * The menu record itself, for its admin-editable name. Cached under its own
     * key so renaming a menu does not invalidate its items, and vice versa.
     */
    public function findByLocation(MenuLocation $location): ?Menu
    {
        return ModelCache::rememberOne(
            self::MENU_CACHE_PREFIX.$location->value,
            Menu::class,
            fn (): ?Menu => Menu::query()->where('location', $location->value)->first()
        );
    }

    /**
     * Clear one location, or every location when none is given. Both of a
     * location's keys go together - a caller should not have to know there are
     * two.
     */
    public function forget(?MenuLocation $location = null): void
    {
        $locations = $location instanceof MenuLocation ? [$location] : MenuLocation::cases();

        foreach ($locations as $each) {
            Cache::forget(self::CACHE_PREFIX.$each->value);
            Cache::forget(self::MENU_CACHE_PREFIX.$each->value);
        }
    }
}
