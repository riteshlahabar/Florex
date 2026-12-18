<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use App\Support\Cache\ModelCache;
use App\Support\Database\LikeSearch;
use Florex\Catalog\Models\Colour;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\LazyCollection;

/**
 * Backs the shop's "Flower Colour" filter. The list changes only when an admin
 * edits it, so it is cached under one key and invalidated on save.
 */
class ColourRepository implements TableSource
{
    public const CACHE_KEY = 'catalog.colours.active';

    /**
     * @return Collection<int, Colour>
     */
    public function active(): Collection
    {
        return ModelCache::rememberMany(self::CACHE_KEY, Colour::class, fn (): Collection => Colour::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'hex', 'sort_order']));
    }

    /**
     * The admin list. Deliberately NOT `active()`: an admin has to see the
     * switched-off colours in order to switch one back on, and reading the
     * cached list would also mean a colour just saved did not appear.
     *
     * @return LengthAwarePaginator<int, Colour>
     */
    public function paginateForTable(TableQuery $query): LengthAwarePaginator
    {
        return $this->forTable($query)->paginate($query->perPage);
    }

    /**
     * @return LazyCollection<int, Colour>
     */
    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->cursor();
    }

    /**
     * Every colour for the product form's picker, switched-off ones included.
     *
     * A product may legitimately keep a colour tag whose swatch is currently
     * off the shop filter - hiding it here would silently drop the tag the next
     * time anyone saved that product.
     *
     * @return Collection<int, Colour>
     */
    public function allForPicker(): Collection
    {
        return Colour::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'hex', 'is_active']);
    }

    public function productCount(Colour $colour): int
    {
        return $colour->products()->count();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return Builder<Colour>
     */
    private function forTable(TableQuery $query): Builder
    {
        return Colour::query()
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                // Bound parameters, not interpolation. A search box is the
                // most-typed-into field in the panel.
                $builder->where(function (Builder $match) use ($term): void {
                    LikeSearch::where($match, 'name', $term);
                    LikeSearch::orWhere($match, 'slug', $term);
                    LikeSearch::orWhere($match, 'hex', $term);
                });
            })
            ->when($query->filter('status') !== null, fn (Builder $builder) => $builder
                ->where('is_active', $query->filter('status') === 'active'))
            ->when(
                $query->sortColumn !== null,
                // The id settles ties, so no row repeats or goes missing between pages.
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection)->orderBy('colours.id'),
                // The storefront's own order, so the admin list reads the way
                // the shop filter does.
                fn (Builder $builder) => $builder->orderBy('sort_order')->orderBy('id'),
            );
    }
}
