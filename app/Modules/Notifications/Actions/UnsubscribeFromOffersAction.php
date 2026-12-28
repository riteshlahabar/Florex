<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationPreferenceRepository;

/**
 * Stops marketing emails, from the link in one of them. The number in the link
 * is signed; it is never a number the visitor chose.
 */
class UnsubscribeFromOffersAction
{
    public function __construct(private readonly NotificationPreferenceRepository $preferences) {}

    public function handle(int $userId): void
    {
        // No row means no consent, so there is nothing to stop. The account may
        // also be gone, and then a row could not be made.
        if ($this->preferences->findForUser($userId) !== null) {
            $this->preferences->save($userId, ['promotional_email' => false]);
        }
    }
}
