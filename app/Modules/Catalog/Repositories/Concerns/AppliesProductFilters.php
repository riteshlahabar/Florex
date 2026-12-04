<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Concerns;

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
     * @param  Builder<Product>  $query
     * @param  array<int, int>  $categoryIds  a category and its descendants
     */
    protected function applyCategory(Builder $query, ProductFilters $filters, array $categoryIds): void
    {
        if ($categoryIds !== []) {
            $query->whereIn('category_id', $categoryIds);

            return;
        }

        if ($filters->categoryId !== null) {
            $query->where('category_id', $filters->categoryId);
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
        if ($filters->search === null) {
            return;
        }

        $term = '%'.$filters->search.'%';

        $query->where(fn (Builder $scoped) => $scoped
            ->where('products.name', 'like', $term)
            ->orWhere('products.sku', 'like', $term)
            ->orWhere('products.description', 'like', $term));
    }

    /**
     * Price bounds apply to the sellable variants, so a product is in range
     * when something a customer can actually buy is in range.
     *
     * @param  Builder<Product>  $query
     */
    protected function applyPriceRange(Builder $query, ProductFilters $filters): void
    {
        if ($filters->minPaise !== null) {
            $query->whereHas('variants', fn (Builder $variants) => $variants
                ->where('is_active', true)
                ->where('price_paise', '>=', $filters->minPaise));
        }

        if ($filters->maxPaise !== null) {
            $query->whereHas('variants', fn (Builder $variants) => $variants
                ->where('is_active', true)
                ->where('price_paise', '<=', $filters->maxPaise));
        }
    }
}
