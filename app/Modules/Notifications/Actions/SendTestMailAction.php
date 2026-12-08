<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use App\Support\Dates;
use App\Support\Mail\RuntimeMailConfig;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Mail\TemplatedMail;
use Illuminate\Contracts\Mail\Factory as MailFactory;

/**
 * Sends one email with whatever credentials are saved in the mail settings.
 *
 * The point is the failure, not the success: SMTP credentials are the kind of
 * thing that is wrong in a way nobody notices until a customer cannot sign in.
 * This surfaces the transport's own error to the admin who just typed them,
 * while they are still on the screen - so the exception is deliberately not
 * caught here.
 */
class SendTestMailAction
{
    public function __construct(
        private readonly RuntimeMailConfig $mailConfig,
        private readonly MailFactory $mail,
    ) {}

    public function handle(string $to): void
    {
        $this->mailConfig->apply();

        $sentAt = Dates::dateTime(now());

        $message = new RenderedMessage(
            body: "This is a test email from the FLOREX admin panel, sent at {$sentAt} IST.\n\n"
                .'If it reached you, the mail settings are working and customers can receive their sign-in codes.',
            subject: 'FLOREX mail settings test',
        );

        // Resolved after apply(), because apply() discards the mailer the
        // manager had already built with the previous credentials.
        $this->mail->mailer()->to($to)->send(new TemplatedMail($message));
    }
}
