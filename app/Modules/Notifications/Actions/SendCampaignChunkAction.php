<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Customers\Models\User;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\NotificationRecipient;
use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Repositories\CampaignAudienceRepository;
use Florex\Notifications\Repositories\CampaignRepository;

/**
 * Queues a campaign for its next few customers. Safe to run again for the same
 * ones: SendNotificationAction claims each customer and channel once per
 * campaign, and checks their consent again.
 */
class SendCampaignChunkAction
{
    /**
     * Small, with a pause between two (SendCampaignChunkJob), so order and
     * payment messages on the same queue never wait behind a whole campaign.
     */
    public const int CUSTOMERS = 50;

    public function __construct(
        private readonly CampaignRepository $campaigns,
        private readonly CampaignAudienceRepository $audience,
        private readonly SendNotificationAction $send,
    ) {}

    /**
     * @return int|null the customer to go on after; null when nobody is left
     */
    public function handle(int $campaignId, int $afterUserId): ?int
    {
        $campaign = $this->campaigns->findSending($campaignId);

        if ($campaign === null) {
            return null;
        }

        $customers = $this->audience->after($afterUserId, $campaign->channels->all(), self::CUSTOMERS);

        foreach ($customers as $customer) {
            $this->send->handle($this->context($campaign, $customer), $this->channelsFor($campaign, $customer));
        }

        if ($customers->count() < self::CUSTOMERS) {
            $this->campaigns->finish($campaignId, CampaignStatus::Sent);

            return null;
        }

        return (int) $customers->last()?->getKey();
    }

    private function context(Campaign $campaign, User $customer): NotificationContext
    {
        return new NotificationContext(
            event: NotificationEvent::OfferCampaign,
            recipient: NotificationRecipient::customer($customer),
            variables: ['title' => $campaign->title, 'message' => $campaign->message],
            action: ['type' => 'shop'],
            reference: 'campaign:'.$campaign->getKey(),
            campaignId: (int) $campaign->getKey(),
        );
    }

    /**
     * The campaign's channels this customer can be reached on, so a customer
     * without the app does not count as a failed push.
     *
     * @return array<int, NotificationChannel>
     */
    private function channelsFor(Campaign $campaign, User $customer): array
    {
        return $campaign->channels
            ->filter(fn (NotificationChannel $channel): bool => match ($channel) {
                NotificationChannel::Fcm => (bool) $customer->device_tokens_exists,
                NotificationChannel::Mail => filled($customer->email),
                default => false,
            })
            ->values()
            ->all();
    }
}
