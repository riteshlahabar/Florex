<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Content\Events\ContactFormSubmitted;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * A customer wrote in through the contact form. The alert carries the topic
 * and who to reply to; the message itself is read in the admin panel.
 */
class NotifyAdminContactSubmitted
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(ContactFormSubmitted $event): void
    {
        $submission = $event->submission;

        $this->alertAdmin->handle(
            NotificationEvent::AdminContactSubmitted,
            [
                'title' => (string) $submission->topic,
                'message' => sprintf(
                    'New message from %s (%s) about "%s"%s. Reply from Customers > Messages in the admin panel.',
                    (string) $submission->name,
                    (string) $submission->contact,
                    (string) $submission->topic,
                    $submission->order_number ? ' on order '.$submission->order_number : '',
                ),
            ],
            reference: 'contact:'.$submission->getKey(),
        );
    }
}
