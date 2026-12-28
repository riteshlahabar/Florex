<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Repositories\NotificationPreferenceRepository;
use Florex\Notifications\Repositories\NotificationTemplateRepository;

/**
 * Which channels an event actually reaches for one recipient.
 *
 * Two gates, in this order:
 *
 * 1. **An active template row.** Channel choice per event is admin-editable, so
 *    the admin turning a channel off is a deactivated row, not a code change.
 * 2. **The customer's promotional opt-ins** - and only for promotional events.
 *    No yes, no message (D-23a).
 *    Transactional notifications concern money the customer has already paid,
 *    so an opt-out can never suppress one. That asymmetry is the whole reason
 *    this check is here and not inside the template lookup.
 */
class ResolveChannelsAction
{
    public function __construct(
        private readonly NotificationTemplateRepository $templates,
        private readonly NotificationPreferenceRepository $preferences,
    ) {}

    /**
     * @return array<int, NotificationChannel>
     */
    public function handle(NotificationContext $context): array
    {
        $channels = $this->templates->activeChannelsFor($context->event);

        if (! $context->event->isPromotional()) {
            return $channels;
        }

        $userId = $context->recipient->userId;

        if ($userId === null) {
            return [];
        }

        $opted = $this->preferences->forUser($userId);

        return array_values(array_filter(
            $channels,
            fn (NotificationChannel $channel): bool => match ($channel) {
                NotificationChannel::Fcm => $opted['promotional_push'],
                NotificationChannel::Mail => $opted['promotional_email'],
                // No other channel has a consent of its own.
                default => false,
            },
        ));
    }
}
