<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Menus and their items for the panel. The four menu locations are fixed in
 * code (MenuLocation); items under them are the admin's.
 *
 * @extends SimpleTableSource<MenuItem>
 */
class MenuAdminRepository extends SimpleTableSource
{
    /**
     * @return Collection<int, Menu>
     */
    public function menus(): Collection
    {
        return Menu::query()->orderBy('id')->get();
    }

    public function findMenuByLocation(string $location): ?Menu
    {
        return Menu::query()->where('location', $location)->first();
    }

    public function findItem(int $menuId, string $label, ?int $parentId): ?MenuItem
    {
        return MenuItem::query()->where('menu_id', $menuId)->where('label', $label)->where('parent_id', $parentId)->first();
    }

    public function renameMenu(Menu $menu, string $name): void
    {
        $menu->update(['name' => $name]);
    }

    /**
     * Top-level items of one menu, for the parent picker. One level deep: the
     * storefront menus render a parent and its children, nothing deeper.
     *
     * @return array<int, string>
     */
    public function parentOptions(int $menuId, ?int $excluding = null): array
    {
        return MenuItem::query()
            ->where('menu_id', $menuId)
            ->whereNull('parent_id')
            ->when($excluding !== null, fn (Builder $builder) => $builder->whereKeyNot($excluding))
            ->orderBy('sort_order')
            ->pluck('label', 'id')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveItem(?MenuItem $item, array $attributes): MenuItem
    {
        $item ??= new MenuItem;
        $item->fill($attributes)->save();

        return $item->refresh();
    }

    public function deleteItem(MenuItem $item): void
    {
        $item->delete();
    }

    protected function model(): string
    {
        return MenuItem::class;
    }

    protected function searchColumns(): array
    {
        return ['label', 'url'];
    }

    protected function forTable(TableQuery $query): Builder
    {
        return parent::forTable($query)->with(['menu:id,location,name', 'parent:id,label']);
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        if ($query->filter('menu') !== null) {
            $builder->where('menu_id', (int) $query->filter('menu'));
        }
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('menu_id')
            ->orderByRaw('COALESCE(parent_id, id)')
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
