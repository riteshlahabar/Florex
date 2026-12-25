<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Repositories\Admin\ProductQuestionAdminRepository;

/**
 * Customers' questions, the waiting ones first shown. Export only: an imported
 * question is one no customer asked.
 */
class QuestionsTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('product', 'Product'),
            Column::make('body', 'Question'),
            Column::make('answer', 'Answer'),
            Column::make('customer', 'Customer'),
            Column::make('created_at', 'Asked')->sortable(),
            Column::make('state', 'State')->sortable('status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(ProductQuestionAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.questions.rows.question';
    }

    protected function defaultFilters(): array
    {
        return ['state' => 'pending'];
    }

    protected function filterOptions(): array
    {
        return [
            'state' => ['label' => 'State', 'options' => [
                'pending' => 'Waiting', 'approved' => 'Published', 'rejected' => 'Turned down',
            ]],
            'answered' => ['label' => 'Answer', 'options' => ['yes' => 'Answered', 'no' => 'Not answered']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No questions yet. They appear here as soon as customers ask them.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search the question or answer';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var ProductQuestion $row */
        return [
            $row->product?->name,
            $row->body,
            $row->answer,
            $row->user?->name,
            Dates::dateTime($row->created_at),
            $row->status->label(),
        ];
    }
}
