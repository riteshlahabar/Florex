<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Models\ContactSubmission;
use Florex\Content\Repositories\Admin\ContactSubmissionAdminRepository;

/**
 * Contact-form messages. Export only: an imported message would put words in
 * a customer's mouth.
 */
class ContactSubmissionsTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('created_at', 'Received')->sortable(),
            Column::make('name', 'From')->sortable(),
            Column::make('topic', 'Topic')->sortable(),
            Column::make('message', 'Message'),
            Column::make('status', 'State')->sortable(),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(ContactSubmissionAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.customers.rows.message';
    }

    protected function filterOptions(): array
    {
        $states = [];
        foreach (ContactSubmissionStatus::cases() as $status) {
            $states[$status->value] = $status->label();
        }

        return ['state' => ['label' => 'State', 'options' => $states]];
    }

    protected function emptyMessage(): string
    {
        return 'No messages yet. Anything sent through the Contact page lands here.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by name, phone/email, order number or message';
    }

    protected function exportHeadings(): array
    {
        return ['Received', 'Name', 'Contact', 'Topic', 'Order number', 'Message', 'State', 'Handled by', 'Handled at'];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var ContactSubmission $row */
        return [
            Dates::dateTime($row->created_at),
            $row->name,
            $row->contact,
            $row->topic,
            $row->order_number,
            $row->message,
            $row->status->label(),
            $row->handler?->name,
            Dates::dateTime($row->handled_at),
        ];
    }
}
