<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Repositories\Admin\CampaignAdminRepository;
use Florex\Notifications\Support\CampaignChannels;

/**
 * Campaigns, newest first. Export only: an imported one would look like a
 * message customers had been sent.
 */
class CampaignsTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('title', 'Campaign')->sortable(),
            Column::make('channels', 'Channels'),
            Column::make('state', 'Status')->sortable('status'),
            Column::make('sent', 'Sent')->sortable('sent_count')->numeric(),
            Column::make('failed', 'Failed')->sortable('failed_count')->numeric(),
            Column::make('waiting', 'Waiting')->sortable('waiting_count')->numeric(),
            Column::make('started_at', 'Sent on')->sortable(),
            Column::make('sent_by', 'By'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(CampaignAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.campaigns.rows.campaign';
    }

    protected function filterOptions(): array
    {
        return ['state' => ['label' => 'Status', 'options' => CampaignStatus::options()]];
    }

    protected function emptyMessage(): string
    {
        return 'No campaigns yet. A campaign is one message to every customer who asked for offers.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search the title or message';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Campaign $row */
        return [
            $row->title,
            $row->channels->map(fn (NotificationChannel $channel): string => CampaignChannels::label($channel))->implode(', '),
            $row->status->label(),
            $row->sent_count,
            $row->failed_count,
            $row->waiting_count,
            Dates::dateTime($row->started_at),
            $row->sentBy?->name,
        ];
    }
}
