<?php

declare(strict_types=1);

namespace Florex\Notifications\Mail;

use Florex\Notifications\Data\RenderedMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * Carries an admin-edited template as mail.
 *
 * The HTML is built from the rendered body rather than from a Blade view on
 * purpose: the copy lives in `notification_templates` and an admin edits it
 * there, so a view file would be a second place the same words could live. The
 * body is escaped before its newlines become breaks, so a template is content
 * and never markup.
 *
 * A marketing email also carries an unsubscribe link, in its text and in the
 * headers mail programs turn into their own button (RFC 8058, one click).
 */
class TemplatedMail extends Mailable
{
    public function __construct(
        private readonly RenderedMessage $message,
        private readonly ?string $unsubscribeUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->message->subject ?? (string) config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: nl2br(e($this->message->body), false).$this->unsubscribeLine(),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->unsubscribeUrl === null ? [] : [
            'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    private function unsubscribeLine(): string
    {
        return $this->unsubscribeUrl === null
            ? ''
            : '<br><br><small>You get this because you asked for offers from FLOREX. <a href="'.e($this->unsubscribeUrl).'">Unsubscribe</a></small>';
    }
}
