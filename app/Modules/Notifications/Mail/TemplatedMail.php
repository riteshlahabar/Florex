<?php

declare(strict_types=1);

namespace Florex\Notifications\Mail;

use Florex\Notifications\Data\RenderedMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Carries an admin-edited template as mail.
 *
 * The HTML is built from the rendered body rather than from a Blade view on
 * purpose: the copy lives in `notification_templates` and an admin edits it
 * there, so a view file would be a second place the same words could live. The
 * body is escaped before its newlines become breaks, so a template is content
 * and never markup.
 */
class TemplatedMail extends Mailable
{
    public function __construct(private readonly RenderedMessage $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->message->subject ?? (string) config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: nl2br(e($this->message->body), false),
        );
    }
}
