<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Catalog\Events\QuestionAnswered;
use Florex\Customers\Models\User;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\NotificationRecipient;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * Tells the customer who asked that the answer is on the product page, once per
 * question: a later change to the answer is not sent again.
 */
class NotifyQuestionAnswered
{
    public function __construct(private readonly SendNotificationAction $send) {}

    public function handle(QuestionAnswered $event): void
    {
        $question = $event->question->loadMissing(['product', 'user']);

        if (! $question->user instanceof User || ! $question->user->is_active) {
            return;
        }

        $this->send->handle(new NotificationContext(
            event: NotificationEvent::QuestionAnswered,
            recipient: NotificationRecipient::customer($question->user),
            variables: [
                'title' => (string) $question->product?->name,
                'question' => (string) $question->body,
                'answer' => (string) $question->answer,
            ],
            reference: 'question:'.$question->getKey(),
        ));
    }
}
