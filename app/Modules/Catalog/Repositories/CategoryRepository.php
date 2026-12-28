<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use App\Support\Cache\ModelCache;
use App\Support\Database\LikeSearch;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Concerns\FiltersSellable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * The categories - one flat level. The menu is read on every single page
 * render, so it is cached under one key and invalidated explicitly when an
 * admin saves - never with a blanket cache flush.
 */
class CategoryRepository implements TableSource
{
    use FiltersSellable;

    /**
     * Renamed when sub-categories were removed, so a cache warmed before the
     * change (which still held them) is never read again.
     */
    public const MENU_CACHE_KEY = 'catalog.categories.menu.flat';

    /**
     * Active menu categories in shop order, for the nav, the home category
     * grid and the API. Cached as raw rows, see ModelCache.
     *
     * @return Collection<int, Category>
     */
    public function menu(): Collection
    {
        return ModelCache::rememberMany(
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
     * Slug and last change of every category with a public page, for the sitemap.
     *
     * @return Collection<int, Category>
     */
    public function forSitemap(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at']);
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
     * Any category with this slug, active or not - for the admin import.
     */
    public function findAnyBySlug(string $slug): ?Category
    {
        return Category::query()->where('slug', $slug)->first();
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
                $this->whereOnSale($products);
                $this->whereHasSellableVariant($products);
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Every category as `id => name`, in name order, active or not - for the
     * admin filters and pickers.
     *
     * @return array<int, string>
     */
    public function names(): array
    {
        return Category::query()->orderBy('name')->orderBy('id')->pluck('name', 'id')->all();
    }

    /**
     * The product form's dropdown: like names(), with a switched-off category
     * marked so the admin knows the product will not show in the shop.
     *
     * @return array<int, string>
     */
    public function productFormOptions(): array
    {
        return Category::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'is_active'])
            ->mapWithKeys(fn (Category $category): array => [
                $category->id => $category->name.($category->is_active ? '' : ' (off)'),
            ])
            ->all();
    }

    /**
     * The admin Categories list: every category, active or not, in the order
     * the shop shows them.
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
            'offer' => $this->jsonIdUses('offers', 'selection_config', 'category_ids', $category->id),
            'coupon' => $this->jsonIdUses('coupons', 'scope_config', 'category_ids', $category->id),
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
            ->withCount('products')
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                $builder->where(function (Builder $match) use ($term): void {
                    LikeSearch::where($match, 'name', $term);
                    LikeSearch::orWhere($match, 'slug', $term);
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
