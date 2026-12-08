<?php

declare(strict_types=1);

namespace Florex\Customers\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The sign-in code, as mail.
 *
 * Subject and body come from the `otp` settings group, so the owner can reword
 * the one email every customer is guaranteed to read. They arrive here already
 * rendered - the code and the expiry are substituted by OtpPolicy - and are
 * escaped before their newlines become breaks, so admin-edited copy stays
 * content and can never become markup.
 *
 * No Blade view on purpose: a view file would be a second place the same words
 * could live, and the words are a database row. Same reasoning as
 * Notifications' TemplatedMail.
 */
class EmailOtpMail extends Mailable
{
    public function __construct(
        private readonly string $subjectLine,
        private readonly string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(htmlString: nl2br(e($this->body), false));
    }
}
