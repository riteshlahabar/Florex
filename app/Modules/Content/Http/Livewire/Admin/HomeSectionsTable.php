<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\HomeSectionAdminRepository;

/**
 * The homepage, top to bottom - the default order is the order it renders.
 */
class HomeSectionsTable extends DataTable
{
    /** @var array<int, string> */
    public const HEADINGS = ['Type', 'Title', 'Subtitle', 'Order', 'Status', 'Config (JSON)'];

    protected function columns(): array
    {
        return [
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('type', 'Section')->sortable(),
            Column::make('title', 'Title')->sortable(),
            Column::make('status', 'Active'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(HomeSectionAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.content.rows.home-section';
    }

    protected function filterOptions(): array
    {
        $types = [];
        foreach (HomeSectionType::cases() as $type) {
            $types[$type->value] = $type->label();
        }

        return [
            'type' => ['label' => 'Section', 'options' => $types],
            'status' => ['label' => 'Status', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'The homepage has no sections. Add a banner slider, category tiles or a product carousel to build it.';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var HomeSection $row */
        return [$row->type->value, $row->title, $row->subtitle, $row->sort_order,
            $row->is_active ? 'Active' : 'Inactive', json_encode($row->config ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)];
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }
}
