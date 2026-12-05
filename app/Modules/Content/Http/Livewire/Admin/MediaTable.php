<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Content\Models\Media;
use Florex\Content\Repositories\MediaRepository;

/**
 * The media library list.
 *
 * Export only: a spreadsheet row cannot carry an image file, so there is no
 * import here - uploads go through the form above the table.
 */
class MediaTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('preview', 'Image'),
            Column::make('path', 'Path')->sortable(),
            Column::make('alt', 'Description')->sortable(),
            Column::make('size', 'Size (KB)')->sortable()->numeric(),
            Column::make('dimensions', 'Dimensions'),
            Column::make('created_at', 'Uploaded')->sortable(),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(MediaRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.content.rows.media';
    }

    protected function filterOptions(): array
    {
        return [
            'type' => [
                'label' => 'Type',
                'options' => ['image/jpeg' => 'JPG', 'image/png' => 'PNG', 'image/webp' => 'WebP', 'image/gif' => 'GIF'],
            ],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'The library is empty. Upload an image above, then use its path for a product photo, '
            .'a banner or a category tile.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by path or description';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Media $row */
        return [
            $row->path,
            $row->alt,
            (int) round($row->size / 1024),
            $row->width !== null ? "{$row->width}x{$row->height}" : null,
            Dates::dateTime($row->created_at),
        ];
    }

    protected function exportHeadings(): array
    {
        return ['Path', 'Description', 'Size (KB)', 'Dimensions', 'Uploaded'];
    }
}
