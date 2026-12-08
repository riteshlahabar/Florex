<?php

declare(strict_types=1);

namespace Tests\Support;

use Florex\Customers\Mail\EmailOtpMail;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Assert;

/**
 * Reads the code out of the email FLOREX just sent.
 *
 * The code is stored only as a hash, which is the point - so a test cannot
 * look it up in the database and has to read it where the customer does. That
 * keeps these tests honest about the mail actually carrying a usable code:
 * a template that lost its `{code}` placeholder would fail here, not silently
 * ship.
 */
trait InteractsWithEmailedOtp
{
    protected function emailedOtpCode(string $email): string
    {
        $mailables = Mail::sent(EmailOtpMail::class, fn (EmailOtpMail $mail): bool => $mail->hasTo($email));

        Assert::assertNotEmpty($mailables, "No sign-in code was emailed to {$email}.");

        /** @var EmailOtpMail $mail */
        $mail = $mailables->last();

        $body = strip_tags((string) $mail->render());

        Assert::assertSame(
            1,
            preg_match('/\b(\d{4,8})\b/', $body, $match),
            "The email to {$email} carried no code."
        );

        return $match[1];
    }
}
