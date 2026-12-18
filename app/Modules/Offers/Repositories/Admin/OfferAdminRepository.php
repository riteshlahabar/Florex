<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories\Admin;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use App\Support\Database\LikeSearch;
use Florex\Offers\Models\Offer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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

    /**
     * What stops an offer being deleted: storefront links that open its page
     * (`/offers/{slug}`) from a menu item, a banner's button or a homepage
     * section's config. Deleting it would turn every one into a 404.
     *
     * @return list<string> e.g. ["1 menu item", "2 banners"]
     */
    public function deletionBlockers(Offer $offer): array
    {
        $path = '/offers/'.$offer->slug;

        $counts = [
            'menu item' => $this->linkUses('menu_items', 'url', $path),
            'banner' => $this->linkUses('banners', 'cta_link', $path),
            'homepage section' => DB::table('home_sections')->whereNotNull('config')->pluck('config')
                ->filter(fn (mixed $json): bool => $this->mentions(json_decode((string) $json, true), $path))
                ->count(),
        ];

        return array_values(array_filter(array_map(
            fn (string $thing, int $count): ?string => $count > 0 ? $count.' '.$thing.($count === 1 ? '' : 's') : null,
            array_keys($counts),
            $counts,
        )));
    }

    public function delete(Offer $offer): void
    {
        $offer->delete();
    }

    private function linkUses(string $table, string $column, string $path): int
    {
        return LikeSearch::where(DB::table($table), $column, $path)
            ->pluck($column)
            ->filter(fn (mixed $link): bool => $this->mentions($link, $path))
            ->count();
    }

    /**
     * True when a link, or any string inside a decoded config, points at the
     * path. `/offers/rose` must not match a link to `/offers/roses`.
     */
    private function mentions(mixed $value, string $path): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->mentions($item, $path)) {
                    return true;
                }
            }

            return false;
        }

        return is_string($value)
            && preg_match('#'.preg_quote($path, '#').'(?![A-Za-z0-9_-])#', $value) === 1;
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
        $now = now();

        return Offer::query()
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                $builder->where(fn (Builder $match) => LikeSearch::orWhere(
                    LikeSearch::where($match, 'title', $term),
                    'slug',
                    $term,
                ));
            })
            ->when($query->filter('selection') !== null, fn (Builder $builder) => $builder
                ->where('selection_type', $query->filter('selection')))
            ->when($query->filter('status') === 'active', fn (Builder $builder) => $builder
                ->where('is_active', true)
                ->where(fn (Builder $window) => $window->whereNull('ends_at')->orWhere('ends_at', '>=', $now)))
            ->when($query->filter('status') === 'inactive', fn (Builder $builder) => $builder
                ->where('is_active', false))
            ->when($query->filter('status') === 'expired', fn (Builder $builder) => $builder
                ->whereNotNull('ends_at')->where('ends_at', '<', $now))
            ->when(
                $query->sortColumn !== null,
                // The id settles ties, so no row repeats or goes missing between pages.
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection)->orderBy('offers.id'),
                fn (Builder $builder) => $builder->orderBy('sort_order')->orderBy('id'),
            );
    }
}
