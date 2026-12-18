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
            ->with('parent:id,name,parent_id')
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
     * The admin Categories list: top-level categories, active or not, in the
     * order the shop shows them. Sub-categories have their own list, see
     * Admin\SubCategoryAdminRepository.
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
     * The parents offered for a sub-category, as `id => name`: the top-level
     * categories, never itself. Older data nested deeper keeps its own parent
     * on the list, so editing it does not move it.
     *
     * @return array<int, string>
     */
    public function parentOptions(?Category $subCategory = null): array
    {
        return Category::query()
            ->where(fn (Builder $parents) => $parents
                ->whereNull('parent_id')
                ->when($subCategory?->parent_id, fn (Builder $query, int $current) => $query->orWhere('id', $current)))
            ->when($subCategory !== null, fn (Builder $query) => $query->whereKeyNot($subCategory?->id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Parents that still hold products of their own. Those products cannot be
     * saved until each is given one of the sub-categories (ProductRequest).
     *
     * @return Collection<int, Category>
     */
    public function parentsHoldingProducts(): Collection
    {
        return Category::query()
            ->has('children')
            ->has('products')
            ->withCount('products')
            ->orderBy('name')
            ->get();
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
            ->whereNull('parent_id')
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
                // The id settles ties, so no row repeats or goes missing between pages.
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection)->orderBy('categories.id'),
                fn (Builder $builder) => $builder->orderBy('sort_order')->orderBy('id'),
            );
    }
}
