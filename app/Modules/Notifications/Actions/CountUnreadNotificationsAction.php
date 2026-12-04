<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationRepository;

/**
 * The badge count. Its own Action rather than a field on the list response,
 * because the app polls it on resume without wanting a page of rows.
 */
class CountUnreadNotificationsAction
{
    public function __construct(private readonly NotificationRepository $notifications) {}

    public function handle(int $userId): int
    {
        return $this->notifications->unreadCountForUser($userId);
    }
}
