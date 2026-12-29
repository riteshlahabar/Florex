<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Catalog\Events\QuestionAsked;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * A customer's question waits for an answer; it is not public until staff
 * publish it.
 */
class NotifyAdminQuestionPending
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(QuestionAsked $event): void
    {
        $product = (string) $event->question->loadMissing('product')->product?->name;

        $this->alertAdmin->handle(
            NotificationEvent::AdminQuestionPending,
            [
                'title' => $product,
                'message' => "A customer asked about {$product}:\n\n{$event->question->body}\n\nAnswer it from Catalogue > Questions in the admin panel.",
            ],
            reference: 'question:'.$event->question->getKey(),
        );
    }
}
