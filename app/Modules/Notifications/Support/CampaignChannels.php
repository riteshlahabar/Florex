<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * The channels a campaign may use: the ones a customer can say yes or no to.
 */
final class CampaignChannels
{
    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (NotificationEvent::OfferCampaign->defaultChannels() as $channel) {
            $options[$channel->value] = self::label($channel);
        }

        return $options;
    }

    public static function label(NotificationChannel $channel): string
    {
        return match ($channel) {
            NotificationChannel::Fcm => 'Push in the app',
            NotificationChannel::Mail => 'Email',
            NotificationChannel::Sms => 'SMS',
            NotificationChannel::WhatsApp => 'WhatsApp',
            NotificationChannel::Database => 'In the app',
        };
    }

    private function __construct() {}
}
