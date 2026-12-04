<?php

declare(strict_types=1);

namespace Florex\Notifications\Data;

use Florex\Notifications\Enums\NotificationEvent;

/**
 * One notifiable moment, ready to send: the event, who it is for, the merge
 * variables the templates may use, and the deep link the app follows when the
 * push is tapped.
 */
final class NotificationContext
{
    /**
     * @param  array<string, string>  $variables
     * @param  array<string, mixed>  $action
     */
    public function __construct(
        public readonly NotificationEvent $event,
        public readonly NotificationRecipient $recipient,
        public readonly array $variables = [],
        public readonly array $action = [],
        public readonly ?int $orderId = null,
    ) {}

    /**
     * Event, recipient, order and channel.
     *
     * The channel is part of the key because the log carries one row per
     * channel: without it the email would claim the key and the SMS would be
     * skipped as a duplicate.
     */
    public function idempotencyKey(string $channel): string
    {
        return implode('|', [
            $this->event->value,
            $this->recipient->keyFragment(),
            'order:'.($this->orderId ?? 0),
            $channel,
        ]);
    }
}
