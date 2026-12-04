<?php

declare(strict_types=1);

namespace Florex\Notifications\Channels;

use Florex\Notifications\Contracts\NotificationChannelDriver;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Mail\TemplatedMail;
use Illuminate\Contracts\Mail\Mailer;
use RuntimeException;

/**
 * Email. Email is optional on a FLOREX account - the phone is the identity - so
 * a customer without one simply does not reach this channel, and that is logged
 * as a failure rather than swallowed: the log is the audit trail for whether
 * the customer was actually told.
 */
class MailChannel implements NotificationChannelDriver
{
    public function __construct(private readonly Mailer $mailer) {}

    public function channel(): NotificationChannel
    {
        return NotificationChannel::Mail;
    }

    public function send(NotificationContext $context, RenderedMessage $message): ?string
    {
        $email = $context->recipient->email;

        if ($email === null || $email === '') {
            throw new RuntimeException('The recipient has no email address.');
        }

        $this->mailer->to($email)->send(new TemplatedMail($message));

        return null;
    }
}
