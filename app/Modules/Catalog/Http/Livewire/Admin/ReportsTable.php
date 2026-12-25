<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Catalog\Models\ContentReport;
use Florex\Catalog\Repositories\Admin\ContentReportAdminRepository;

/**
 * What customers reported, the open ones first shown. Export only.
 */
class ReportsTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('product', 'Product'),
            Column::make('target', 'Kind')->sortable(),
            Column::make('reported_text', 'What it says'),
            Column::make('reason', 'Reason')->sortable(),
            Column::make('customer', 'Reported by'),
            Column::make('created_at', 'Reported')->sortable(),
            Column::make('state', 'State')->sortable('status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(ContentReportAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.reported.rows.report';
    }

    protected function defaultFilters(): array
    {
        return ['state' => 'open'];
    }

    protected function filterOptions(): array
    {
        return [
            'state' => ['label' => 'State', 'options' => [
                'open' => 'Waiting', 'kept' => 'Kept', 'removed' => 'Taken down',
            ]],
            'kind' => ['label' => 'Kind', 'options' => [
                'review' => 'Reviews', 'question' => 'Questions', 'answer' => 'Answers',
            ]],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'Nothing has been reported.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search the reported text or details';
    }

    protected function exportHeadings(): array
    {
        return ['Product', 'Kind', 'What it says', 'Reason', 'Details', 'Reported by', 'Reported', 'State'];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var ContentReport $row */
        return [
            $row->product()?->name,
            $row->target->label(),
            $row->reported_text,
            $row->reason->label(),
            $row->note,
            $row->user?->name,
            Dates::dateTime($row->created_at),
            $row->status->label(),
        ];
    }
}
