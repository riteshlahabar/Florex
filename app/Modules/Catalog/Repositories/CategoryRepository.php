<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use App\Support\Cache\ModelCache;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Concerns\FiltersSellable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * The taxonomy. The menu tree is read on every single page render, so it is
 * cached under one key and invalidated explicitly when an admin saves - never
 * with a blanket cache flush.
 */
class CategoryRepository implements TableSource
{
    use FiltersSellable;

    public const MENU_CACHE_KEY = 'catalog.categories.menu';

    /**
     * Top-level menu categories with their children, for the nav and the home
     * category grid.
     *
     * The query fetches parents and children in one flat set and ModelCache
     * rebuilds the nesting after the cache read - relations do not survive
     * hydration, and caching the models themselves does not survive the cache
     * at all. See ModelCache.
     *
     * @return Collection<int, Category>
     */
    public function menuTree(): Collection
    {
        return ModelCache::rememberTree(
            self::MENU_CACHE_KEY,
            Category::class,
            fn (): Collection => Category::query()
                ->where('is_active', true)
                ->where('show_in_menu', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
        );
    }

    /**
     * Null rather than an exception: the caller decides what a miss means.
     */
    public function findBySlug(string $slug): ?Category
    {
        return Category::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->first();
    }

    /**
     * The shop sidebar list. Counts only products a customer could actually
     * buy, otherwise the sidebar advertises a category whose every product is
     * inactive or has no sellable variant.
     *
     * @return Collection<int, Category>
     */
    public function activeWithProductCounts(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->withCount(['products' => function (Builder $products): void {
                $products->where('products.is_active', true);
                $this->whereHasSellableVariant($products);
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * The category's own id plus every descendant, so /category/{slug} includes
     * the children rather than looking empty on a parent category.
     *
     * @return array<int, int>
     */
    public function descendantIds(Category $category): array
    {
        $ids = [$category->id];
        $frontier = [$category->id];

        // Iterative rather than recursive: the tree is shallow and this keeps
        // it to one query per level instead of one per node.
        while ($frontier !== []) {
            $children = Category::query()
                ->where('is_active', true)
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->all();

            $children = array_values(array_diff($children, $ids));

            if ($children === []) {
                break;
            }

            $ids = [...$ids, ...$children];
            $frontier = $children;
        }

        return $ids;
    }

    /**
     * The admin list. Every category, active or not, in tree order - a parent
     * immediately followed by its children, so the screen reads as the
     * taxonomy rather than as an alphabetical jumble of unrelated names.
     *
     * Tree order is produced by sorting on the parent's own position first
     * (`COALESCE(parent_id, id)`), which is one query. The obvious alternative,
     * loading the roots and recursing, is one query per level and loses
     * server-side pagination the moment the tree is deeper than a page.
     *
     * @return LengthAwarePaginator<int, Category>
     */
    public function paginateForTable(TableQuery $query): LengthAwarePaginator
    {
        return $this->forTable($query)->paginate($query->perPage);
    }

    /**
     * @return LazyCollection<int, Category>
     */
    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->cursor();
    }

    /**
     * Every category as a flat `id => name` list for a parent picker, with
     * `$excluding` and its descendants removed.
     *
     * The exclusion is not cosmetic: a category made its own descendant's child
     * is a cycle, and `descendantIds()` would then answer with a set that never
     * reaches the root. Offering the option at all is the bug.
     *
     * @return array<int, string>
     */
    public function selectableParents(?Category $excluding = null): array
    {
        $forbidden = $excluding instanceof Category
            ? $this->descendantIdsIncludingInactive($excluding)
            : [];

        return Category::query()
            ->when($forbidden !== [], fn (Builder $builder) => $builder->whereNotIn('id', $forbidden))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Like `descendantIds()`, but it does **not** filter on `is_active`.
     *
     * The storefront version only walks live categories, which is right for a
     * shop page. Reused for the parent picker it would offer a switched-off
     * child as a valid parent and let an admin build the cycle anyway.
     *
     * @return array<int, int>
     */
    public function descendantIdsIncludingInactive(Category $category): array
    {
        $ids = [$category->id];
        $frontier = [$category->id];

        while ($frontier !== []) {
            $children = Category::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->all();

            $children = array_values(array_diff($children, $ids));

            if ($children === []) {
                break;
            }

            $ids = [...$ids, ...$children];
            $frontier = $children;
        }

        return $ids;
    }

    public function forget(): void
    {
        Cache::forget(self::MENU_CACHE_KEY);
    }

    /**
     * What still points at a category, in words for the admin - empty when it
     * is safe to delete. Offers and homepage sections hold category ids in JSON,
     * so those are decoded rather than matched with LIKE.
     *
     * @return array<int, string>
     */
    public function dependencies(Category $category): array
    {
        $counts = [
            'product' => $category->products()->count(),
            'sub-category' => $category->children()->count(),
            'offer' => $this->jsonIdUses('offers', 'selection_config', 'category_ids', $category->id),
            'homepage section' => $this->jsonIdUses('home_sections', 'config', 'category_ids', $category->id),
        ];

        return array_values(array_filter(array_map(
            fn (string $thing, int $count): ?string => $count > 0 ? $count.' '.$thing.($count === 1 ? '' : 's') : null,
            array_keys($counts),
            $counts,
        )));
    }

    private function jsonIdUses(string $table, string $column, string $key, int $id): int
    {
        $uses = 0;

        foreach (DB::table($table)->whereNotNull($column)->pluck($column) as $json) {
            $ids = (array) (json_decode((string) $json, true)[$key] ?? []);

            $uses += in_array($id, array_map('intval', $ids), true) ? 1 : 0;
        }

        return $uses;
    }

    /**
     * @return Builder<Category>
     */
    private function forTable(TableQuery $query): Builder
    {
        return Category::query()
            ->with('parent:id,name')
            ->withCount('products')
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                $builder->where(function (Builder $match) use ($term): void {
                    $match->where('name', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%");
                });
            })
            ->when($query->filter('status') !== null, fn (Builder $builder) => $builder
                ->where('is_active', $query->filter('status') === 'active'))
            ->when($query->filter('menu') !== null, fn (Builder $builder) => $builder
                ->where('show_in_menu', $query->filter('menu') === 'shown'))
            ->when(
                $query->sortColumn !== null,
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection),
                // Tree order: the parent's position, then parents before
                // their own children, then the sibling order the admin set.
                // Raw, but constant - no part of the request reaches it.
                fn (Builder $builder) => $builder
                    ->orderByRaw('COALESCE(parent_id, id)')
                    ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            );
    }
}
