<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Enums\NotificationLogStatus;
use Florex\Notifications\Models\Campaign;
use Illuminate\Database\Eloquent\Builder;

/**
 * Campaigns with how many messages of each were sent, failed and wait.
 *
 * @extends SimpleTableSource<Campaign>
 */
class CampaignAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return Campaign::class;
    }

    protected function searchColumns(): array
    {
        return ['title', 'message'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->latest('created_at');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->with('sentBy:id,name')->withCount([
            'deliveries as sent_count' => fn (Builder $logs) => $logs->where('status', NotificationLogStatus::Sent),
            'deliveries as failed_count' => fn (Builder $logs) => $logs->where('status', NotificationLogStatus::Failed),
            'deliveries as waiting_count' => fn (Builder $logs) => $logs->where('status', NotificationLogStatus::Queued),
        ]);

        $status = $query->filter('state');
        $status = is_string($status) ? CampaignStatus::tryFrom($status) : null;

        if ($status !== null) {
            $builder->where('status', $status);
        }
    }
}
