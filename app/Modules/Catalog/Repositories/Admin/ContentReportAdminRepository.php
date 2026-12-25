<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Catalog\Enums\ReportStatus;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Models\ContentReport;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reported reviews, questions and answers, oldest first.
 *
 * @extends SimpleTableSource<ContentReport>
 */
class ContentReportAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return ContentReport::class;
    }

    protected function searchColumns(): array
    {
        return ['reported_text', 'note'];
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
        $builder->with([
            'review:id,product_id', 'review.product:id,name,slug',
            'question:id,product_id', 'question.product:id,name,slug',
            'user:id,name',
        ]);

        $status = ReportStatus::tryFrom((string) $query->filter('state'));
        if ($status !== null) {
            $builder->where('status', $status);
        }

        $target = ReportTarget::tryFrom((string) $query->filter('kind'));
        if ($target !== null) {
            $builder->where('target', $target);
        }
    }
}
