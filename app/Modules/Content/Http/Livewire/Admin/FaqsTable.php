<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Content\Models\Faq;
use Florex\Content\Repositories\Admin\FaqAdminRepository;

class FaqsTable extends DataTable
{
    /** @var array<int, string> */
    public const HEADINGS = ['Category', 'Question', 'Answer', 'Order', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('category', 'Group')->sortable(),
            Column::make('question', 'Question')->sortable(),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(FaqAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.content.rows.faq';
    }

    protected function filterOptions(): array
    {
        return [
            'category' => ['label' => 'Group', 'options' => app(FaqAdminRepository::class)->categories()],
            'status' => ['label' => 'Status', 'options' => ['active' => 'Shown', 'inactive' => 'Hidden']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No FAQs yet. They appear on the shop\'s FAQ page, grouped under each category.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search questions and answers';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Faq $row */
        return [$row->category, $row->question, $row->answer, $row->sort_order, $row->is_active ? 'Active' : 'Inactive'];
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }
}
