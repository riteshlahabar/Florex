<?php

declare(strict_types=1);

namespace Florex\Notifications\Channels;

use Florex\Notifications\Contracts\NotificationChannelDriver;
use Florex\Notifications\Contracts\WhatsAppSender;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;
use RuntimeException;

/**
 * Order updates on WhatsApp, to the number the customer signs in with. Like
 * SMS there is no subject: the rendered body is the whole message.
 */
class WhatsAppChannel implements NotificationChannelDriver
{
    public function __construct(private readonly WhatsAppSender $whatsapp) {}

    public function channel(): NotificationChannel
    {
        return NotificationChannel::WhatsApp;
    }

    public function send(NotificationContext $context, RenderedMessage $message): ?string
    {
        $phone = (string) $context->recipient->phone;

        if ($phone === '') {
            throw new RuntimeException('The recipient has no phone number.');
        }

        $this->whatsapp->send($phone, $message->body);

        return null;
    }
}
