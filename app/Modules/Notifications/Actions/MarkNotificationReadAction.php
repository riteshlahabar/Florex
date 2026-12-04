<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Marks one notification read.
 *
 * `/notifications/{id}` is an IDOR surface. The lookup is scoped to the caller
 * and somebody else's id raises a not-found, so the answer is **404, not 403** -
 * a 403 would confirm the row exists.
 *
 * Re-reading an already-read notification is a no-op rather than an error: the
 * app marks rows read optimistically and may retry after a dropped connection.
 */
class MarkNotificationReadAction
{
    public function __construct(private readonly NotificationRepository $notifications) {}

    public function handle(string $notificationId, int $userId): DatabaseNotification
    {
        $notification = $this->notifications->findForUser($notificationId, $userId);

        if ($notification === null) {
            throw (new ModelNotFoundException)->setModel(DatabaseNotification::class, [$notificationId]);
        }

        $this->notifications->markRead($notification);

        return $notification->refresh();
    }
}
