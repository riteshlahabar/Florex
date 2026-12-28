<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories\Admin;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use App\Support\Database\LikeSearch;
use Florex\Offers\Models\Coupon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Coupons as the admin sees them: every one, live or not, with how often it
 * has been used.
 */
class CouponAdminRepository implements TableSource
{
    public function findByCode(string $code): ?Coupon
    {
        return Coupon::query()->where('code', mb_strtoupper(trim($code)))->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(?Coupon $coupon, array $attributes): Coupon
    {
        $coupon ??= new Coupon;
        $coupon->fill($attributes)->save();

        return $coupon->refresh();
    }

    /**
     * What stops a coupon being deleted: its redemptions, and orders that name
     * it - a rejected or cancelled order loses its redemption but still
     * records the coupon it was placed with.
     *
     * @return list<string> e.g. ["2 redemptions", "3 orders"]
     */
    public function deletionBlockers(Coupon $coupon): array
    {
        $counts = [
            'redemption' => DB::table('coupon_redemptions')->where('coupon_id', $coupon->id)->count(),
            'order' => DB::table('orders')->where('coupon_id', $coupon->id)->count(),
        ];

        return array_values(array_filter(array_map(
            fn (string $thing, int $count): ?string => $count > 0 ? $count.' '.$thing.($count === 1 ? '' : 's') : null,
            array_keys($counts),
            $counts,
        )));
    }

    public function delete(Coupon $coupon): void
    {
        $coupon->delete();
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
     * @return Builder<Coupon>
     */
    private function forTable(TableQuery $query): Builder
    {
        $now = now();

        return Coupon::query()
            ->withCount('redemptions')
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                $builder->where(fn (Builder $match) => LikeSearch::orWhere(
                    LikeSearch::where($match, 'code', mb_strtoupper($term)),
                    'description',
                    $term,
                ));
            })
            ->when($query->filter('type') !== null, fn (Builder $builder) => $builder
                ->where('type', $query->filter('type')))
            ->when($query->filter('status') === 'draft', fn (Builder $builder) => $builder
                ->where('is_draft', true))
            ->when($query->filter('status') === 'active', fn (Builder $builder) => $builder
                ->where('is_active', true)
                ->where('is_draft', false)
                ->where(fn (Builder $window) => $window->whereNull('ends_at')->orWhere('ends_at', '>=', $now)))
            ->when($query->filter('status') === 'inactive', fn (Builder $builder) => $builder
                ->where('is_active', false)
                ->where('is_draft', false))
            ->when($query->filter('status') === 'expired', fn (Builder $builder) => $builder
                ->whereNotNull('ends_at')->where('ends_at', '<', $now))
            ->when(
                $query->sortColumn !== null,
                // The id settles ties, so no row repeats or goes missing between pages.
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection)->orderBy('coupons.id'),
                fn (Builder $builder) => $builder->latest('id'),
            );
    }
}
