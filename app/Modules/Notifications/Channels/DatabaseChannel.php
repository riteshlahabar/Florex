<?php

declare(strict_types=1);

namespace Florex\Notifications\Channels;

use Florex\Notifications\Contracts\NotificationChannelDriver;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Repositories\NotificationRepository;
use RuntimeException;

/**
 * The in-app notification centre.
 *
 * `data` carries the title, body and the action the app deep-links on, so a tap
 * on a push and a tap on a centre row route to the same screen.
 */
class DatabaseChannel implements NotificationChannelDriver
{
    public function __construct(private readonly NotificationRepository $notifications) {}

    public function channel(): NotificationChannel
    {
        return NotificationChannel::Database;
    }

    public function send(NotificationContext $context, RenderedMessage $message): ?string
    {
        $user = $context->recipient->user;

        if ($user === null) {
            throw new RuntimeException('The in-app centre needs a customer; operations alerts have none.');
        }

        $notification = $this->notifications->create(
            $context->event->value,
            $user->getMorphClass(),
            (int) $user->getKey(),
            [
                'event' => $context->event->value,
                'title' => $message->subject ?? '',
                'body' => $message->body,
                'action' => $context->action,
            ],
        );

        return (string) $notification->getKey();
    }
}
