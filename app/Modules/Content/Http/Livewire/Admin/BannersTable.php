<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Content\Models\Banner;
use Florex\Content\Repositories\Admin\BannerAdminRepository;

class BannersTable extends DataTable
{
    /** @var array<int, string> */
    public const HEADINGS = ['Title', 'Subtitle', 'Image', 'Mobile image', 'Button label', 'Button link', 'Starts', 'Ends', 'Order', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('image', 'Image'),
            Column::make('title', 'Banner')->sortable(),
            Column::make('window', 'Shows'),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(BannerAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.content.rows.banner';
    }

    protected function filterOptions(): array
    {
        return ['status' => ['label' => 'Status', 'options' => ['active' => 'On', 'inactive' => 'Off']]];
    }

    protected function emptyMessage(): string
    {
        return 'No banners yet. Banners are the large slides at the top of the homepage.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by heading';
    }

    /**
     * Banners are import-only: the owner removed banner export.
     */
    protected function exportable(): bool
    {
        return false;
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Banner $row */
        return [$row->title, $row->subtitle, $row->image, $row->mobile_image, $row->cta_text, $row->cta_link,
            Dates::dateTime($row->starts_at), Dates::dateTime($row->ends_at), $row->sort_order,
            $row->is_active ? 'Active' : 'Inactive'];
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }
}
