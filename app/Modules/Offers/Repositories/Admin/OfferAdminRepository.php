<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories\Admin;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use Florex\Offers\Models\Offer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * Offer collections as the admin sees them - every one, including those
 * scheduled for later or already over.
 */
class OfferAdminRepository implements TableSource
{
    public function findBySlug(string $slug): ?Offer
    {
        return Offer::query()->where('slug', $slug)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(?Offer $offer, array $attributes): Offer
    {
        $offer ??= new Offer;
        $offer->fill($attributes)->save();

        return $offer->refresh();
    }

    public function paginateForTable(TableQuery $query): LengthAwarePaginator
    {
        return $this->forTable($query)->paginate($query->perPage);
    }

    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->cursor();
    }

    /**
     * @return Builder<Offer>
     */
    private function forTable(TableQuery $query): Builder
    {
        return Offer::query()
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                $builder->where(fn (Builder $match) => $match
                    ->where('title', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%"));
            })
            ->when($query->filter('selection') !== null, fn (Builder $builder) => $builder
                ->where('selection_type', $query->filter('selection')))
            ->when($query->filter('status') !== null, fn (Builder $builder) => $builder
                ->where('is_active', $query->filter('status') === 'active'))
            ->when(
                $query->sortColumn !== null,
                // The id settles ties, so no row repeats or goes missing between pages.
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection)->orderBy('offers.id'),
                fn (Builder $builder) => $builder->orderBy('sort_order')->orderBy('id'),
            );
    }
}
