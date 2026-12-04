<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationRepository;

/**
 * Clears the badge. Returns how many rows were still unread, so the client can
 * reconcile a count it had cached.
 */
class MarkAllNotificationsReadAction
{
    public function __construct(private readonly NotificationRepository $notifications) {}

    public function handle(int $userId): int
    {
        return $this->notifications->markAllReadForUser($userId);
    }
}
