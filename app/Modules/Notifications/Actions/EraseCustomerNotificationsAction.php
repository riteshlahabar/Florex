<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationLogRepository;
use Florex\Notifications\Repositories\NotificationPreferenceRepository;
use Florex\Notifications\Repositories\NotificationRepository;

/**
 * Deletes the in-app messages and the choices of an account being deleted. The
 * send log stays, without the errors: it holds an event, a channel and an id.
 */
class EraseCustomerNotificationsAction
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly NotificationPreferenceRepository $preferences,
        private readonly NotificationLogRepository $logs,
    ) {}

    public function handle(int $userId): void
    {
        $this->notifications->deleteAllForUser($userId);
        $this->preferences->deleteForUser($userId);
        $this->logs->clearErrorsForUser($userId);
    }
}
