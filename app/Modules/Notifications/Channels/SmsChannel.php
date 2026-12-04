<?php

declare(strict_types=1);

namespace Florex\Notifications\Channels;

use Florex\Notifications\Contracts\NotificationChannelDriver;
use Florex\Notifications\Contracts\SmsGateway;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;
use RuntimeException;

/**
 * SMS. The gateway sits behind SmsGateway, so the DLT/TRAI-registered provider
 * drops in without this class changing - see docs/06-integrations/sms.md.
 *
 * SMS has no subject; the rendered body is the whole message.
 */
class SmsChannel implements NotificationChannelDriver
{
    public function __construct(private readonly SmsGateway $gateway) {}

    public function channel(): NotificationChannel
    {
        return NotificationChannel::Sms;
    }

    public function send(NotificationContext $context, RenderedMessage $message): ?string
    {
        $phone = $context->recipient->phone;

        if ($phone === null || $phone === '') {
            throw new RuntimeException('The recipient has no phone number.');
        }

        return $this->gateway->send($phone, $message->body);
    }
}
