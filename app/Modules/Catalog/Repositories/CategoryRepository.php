<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Concerns\FiltersSellable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The taxonomy. The menu tree is read on every single page render, so it is
 * cached under one key and invalidated explicitly when an admin saves - never
 * with a blanket cache flush.
 */
class CategoryRepository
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

    public function forget(): void
    {
        Cache::forget(self::MENU_CACHE_KEY);
    }
}
