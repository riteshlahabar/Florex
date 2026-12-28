<?php

declare(strict_types=1);

namespace Florex\Notifications\Channels;

use App\Support\Mail\RuntimeMailConfig;
use Florex\Notifications\Contracts\NotificationChannelDriver;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Mail\TemplatedMail;
use Florex\Notifications\Support\UnsubscribeLink;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use RuntimeException;

/**
 * Email, on the credentials the admin saved in the mail settings.
 *
 * A customer always has an email address - it is the account's identity - but
 * an admin alert recipient list can be empty, so a missing address is still
 * refused loudly rather than swallowed: the notification log is the audit trail
 * for whether anyone was actually told.
 */
class MailChannel implements NotificationChannelDriver
{
    public function __construct(
        private readonly MailFactory $mail,
        private readonly RuntimeMailConfig $mailConfig,
    ) {}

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

        /*
         | Applied per send, and the mailer resolved afterwards: this runs on a
         | queue worker too, where a long-lived process would otherwise keep the
         | transport it booted with hours after the admin changed the mailbox.
         */
        $this->mailConfig->apply();

        $this->mail->mailer()->to($email)->send(new TemplatedMail($message, $this->unsubscribeUrl($context)));

        return null;
    }

    /**
     * Every marketing email carries a way out. Added here and not in the
     * template, so no wording can leave it out.
     */
    private function unsubscribeUrl(NotificationContext $context): ?string
    {
        $userId = $context->recipient->userId;

        return $context->event->isPromotional() && $userId !== null ? UnsubscribeLink::for($userId) : null;
    }
}
