<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\Admin\ReviewAdminRepository;

/**
 * Review moderation. Opens on the pending ones; the filter shows decided
 * reviews too, so a published review can still be turned down. Export only -
 * an imported review is a fake one.
 */
class ReviewsTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('product', 'Product'),
            Column::make('rating', 'Rating')->sortable()->numeric(),
            Column::make('body', 'Review'),
            Column::make('customer', 'Customer'),
            Column::make('created_at', 'Submitted')->sortable(),
            Column::make('status', 'Decision'),
        ];
    }

    protected function source(): TableSource
    {
        return app(ReviewAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.reviews.rows.review';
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
            'rating' => ['label' => 'Rating', 'options' => ['5' => '5 stars', '4' => '4 stars', '3' => '3 stars', '2' => '2 stars', '1' => '1 star']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No reviews yet. Nothing a customer writes is visible until it is published here.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search the review text';
    }

    protected function exportHeadings(): array
    {
        return ['Product', 'Rating', 'Review', 'Customer', 'Verified purchase', 'Submitted', 'State'];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Review $row */
        return [
            $row->product?->name,
            $row->rating,
            $row->body,
            $row->user?->name,
            $row->is_verified ? 'Yes' : 'No',
            Dates::dateTime($row->created_at),
            ucfirst($row->status->value),
        ];
    }
}
