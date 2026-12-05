<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Content\Models\Page;
use Florex\Content\Repositories\Admin\PageAdminRepository;

class PagesTable extends DataTable
{
    /** @var array<int, string> */
    public const HEADINGS = ['Title', 'Slug', 'Meta title', 'Meta description', 'Status', 'Updated', 'Body'];

    protected function columns(): array
    {
        return [
            Column::make('title', 'Page')->sortable(),
            Column::make('slug', 'Address')->sortable(),
            Column::make('updated_at', 'Updated')->sortable(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(PageAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.content.rows.page';
    }

    protected function filterOptions(): array
    {
        return ['status' => ['label' => 'Status', 'options' => ['active' => 'Published', 'inactive' => 'Unpublished']]];
    }

    protected function emptyMessage(): string
    {
        return 'No pages yet. Pages are the About, Delivery and Policies information pages, each at its own address.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by title or slug';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Page $row */
        return [$row->title, $row->slug, $row->meta_title, $row->meta_description,
            $row->is_published ? 'Published' : 'Draft', Dates::dateTime($row->updated_at), $row->body];
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }
}
