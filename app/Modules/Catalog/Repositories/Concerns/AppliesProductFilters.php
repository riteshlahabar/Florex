<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Concerns;

use App\Support\Database\LikeSearch;
use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns a `ProductFilters` into query constraints.
 *
 * Separated from reading products because it is a different job: the repository
 * decides what a visible product is and how to load one, this decides how a
 * customer's filter choices narrow the set. The shop, a category page and a
 * search all arrive here with the same object.
 */
trait AppliesProductFilters
{
    /**
     * A category page wins over the sidebar's category filter.
     *
     * @param  Builder<Product>  $query
     * @param  int|null  $categoryId  the category page being shown, if any
     */
    protected function applyCategory(Builder $query, ProductFilters $filters, ?int $categoryId): void
    {
        $categoryId ??= $filters->categoryId;

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }
    }

    /**
     * @param  Builder<Product>  $query
     */
    protected function applyColours(Builder $query, ProductFilters $filters): void
    {
        if (! $filters->hasColourFilter()) {
            return;
        }

        $query->whereHas(
            'colours',
            fn (Builder $colours) => $colours->whereIn('colours.id', $filters->colourIds)
        );
    }

    /**
     * @param  Builder<Product>  $query
     */
    protected function applySearch(Builder $query, ProductFilters $filters): void
    {
        // Name, SKU, description, flower type, variety, grade, category and colour.
        if ($filters->search === null) {
            return;
        }

        $term = $filters->search;

        $query->where(function (Builder $scoped) use ($term): void {
            LikeSearch::where($scoped, 'products.name', $term);
            LikeSearch::orWhere($scoped, 'products.sku', $term);
            LikeSearch::orWhere($scoped, 'products.description', $term);
            LikeSearch::orWhere($scoped, 'products.flower_type', $term);
            LikeSearch::orWhere($scoped, 'products.variety', $term);
            LikeSearch::orWhere($scoped, 'products.grade', $term);
            $scoped->orWhereHas('category', fn (Builder $category) => LikeSearch::where($category, 'categories.name', $term));
            $scoped->orWhereHas('colours', fn (Builder $colours) => LikeSearch::where($colours, 'colours.name', $term));
        });
    }

    /**
     * Price bounds apply to the sellable variants, so a product is in range
     * when something a customer can actually buy is in range.
     *
     * @param  Builder<Product>  $query
     */
    protected function applyPriceRange(Builder $query, ProductFilters $filters): void
    {
        if (! $filters->hasPriceFilter()) {
            return;
        }

        // One variant has to be inside both ends, not one variant for each.
        $query->whereHas('variants', fn (Builder $variants) => $variants
            ->where('is_active', true)
            ->when($filters->minPaise !== null, fn (Builder $from) => $from->where('price_paise', '>=', $filters->minPaise))
            ->when($filters->maxPaise !== null, fn (Builder $to) => $to->where('price_paise', '<=', $filters->maxPaise)));
    }
}
