<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Review;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reviews for moderation. Oldest first: the customer who reviewed a week ago
 * has waited longest.
 *
 * @extends SimpleTableSource<Review>
 */
class ReviewAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return Review::class;
    }

    protected function searchColumns(): array
    {
        return ['body'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->oldest('created_at')->oldest('id');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->with(['product:id,name,slug', 'user:id,name,phone']);

        $status = ReviewStatus::tryFrom((string) $query->filter('state'));
        if ($status !== null) {
            $builder->where('status', $status);
        }

        if ($query->filter('rating') !== null) {
            $builder->where('rating', (int) $query->filter('rating'));
        }
    }
}
