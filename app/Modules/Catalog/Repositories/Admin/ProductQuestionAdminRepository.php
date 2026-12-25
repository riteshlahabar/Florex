<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Catalog\Enums\QuestionStatus;
use Florex\Catalog\Models\ProductQuestion;
use Illuminate\Database\Eloquent\Builder;

/**
 * Questions for staff to answer, oldest first: that customer has waited longest.
 *
 * @extends SimpleTableSource<ProductQuestion>
 */
class ProductQuestionAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return ProductQuestion::class;
    }

    protected function searchColumns(): array
    {
        return ['body', 'answer'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->oldest('created_at');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->with(['product:id,name,slug', 'user:id,name']);

        $status = QuestionStatus::tryFrom((string) $query->filter('state'));
        if ($status !== null) {
            $builder->where('status', $status);
        }

        match ($query->filter('answered')) {
            'yes' => $builder->whereNotNull('answer'),
            'no' => $builder->whereNull('answer'),
            default => null,
        };
    }
}
