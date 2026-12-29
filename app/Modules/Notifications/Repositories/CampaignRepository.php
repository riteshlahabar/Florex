<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Enums\NotificationLogStatus;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Models\NotificationLog;
use Illuminate\Support\Carbon;

/**
 * Campaigns and how far each has got. Status changes go through the methods
 * here, never through request data.
 */
class CampaignRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(?Campaign $campaign, array $attributes): Campaign
    {
        $campaign ??= new Campaign;
        $campaign->fill($attributes)->save();

        return $campaign->refresh();
    }

    public function lockForUpdate(int $campaignId): ?Campaign
    {
        return Campaign::query()->whereKey($campaignId)->lockForUpdate()->first();
    }

    public function findSending(int $campaignId): ?Campaign
    {
        return Campaign::query()->where('status', CampaignStatus::Sending)->find($campaignId);
    }

    public function markSending(Campaign $campaign, int $adminId): void
    {
        $campaign->forceFill([
            'status' => CampaignStatus::Sending,
            'sent_by' => $adminId,
            'started_at' => $campaign->started_at ?? Carbon::now(),
        ])->save();
    }

    /**
     * Ends the sending, if it is still going on.
     */
    public function finish(int $campaignId, CampaignStatus $status): void
    {
        Campaign::query()
            ->whereKey($campaignId)
            ->where('status', CampaignStatus::Sending)
            ->update(['status' => $status]);
    }

    public function delete(Campaign $campaign): void
    {
        $campaign->delete();
    }

    /**
     * How many messages are waiting, sent and failed on each channel.
     *
     * @return array<string, array<string, int>> channel => status => count
     */
    public function counts(int $campaignId): array
    {
        $counts = [];

        $rows = NotificationLog::query()
            ->where('campaign_id', $campaignId)
            ->toBase()
            ->select(['channel', 'status'])
            ->selectRaw('count(*) as total')
            ->groupBy('channel', 'status')
            ->get();

        foreach ($rows as $row) {
            foreach (NotificationLogStatus::cases() as $status) {
                $counts[$row->channel][$status->value] ??= 0;
            }

            $counts[$row->channel][$row->status] = (int) $row->total;
        }

        return $counts;
    }
}
