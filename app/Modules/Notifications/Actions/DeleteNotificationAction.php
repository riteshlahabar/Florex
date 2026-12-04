<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Dismisses one notification from the centre.
 *
 * Scoped to the caller, and somebody else's id answers 404 - the same IDOR
 * guard as marking one read. The `notification_logs` row is untouched: the log
 * is the audit trail for whether the customer was told, and a customer tidying
 * their inbox must not erase it.
 */
class DeleteNotificationAction
{
    public function __construct(private readonly NotificationRepository $notifications) {}

    public function handle(string $notificationId, int $userId): void
    {
        $notification = $this->notifications->findForUser($notificationId, $userId);

        if ($notification === null) {
            throw (new ModelNotFoundException)->setModel(DatabaseNotification::class, [$notificationId]);
        }

        $this->notifications->delete($notification);
    }
}
