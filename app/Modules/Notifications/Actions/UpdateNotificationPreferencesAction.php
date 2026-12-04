<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationPreferenceRepository;

/**
 * Saves promotional opt-ins.
 *
 * Only the keys the caller sent are changed, so a client that knows about one
 * toggle cannot silently reset another it has never heard of - the Flutter app
 * ships to stores and old builds keep calling this.
 *
 * **Transactional notifications are not represented here and cannot be turned
 * off.** They concern money the customer has already paid: an order rejection
 * and its refund have to reach them.
 */
class UpdateNotificationPreferencesAction
{
    public function __construct(private readonly NotificationPreferenceRepository $preferences) {}

    /**
     * @param  array<string, bool>  $changes
     * @return array<string, bool>
     */
    public function handle(int $userId, array $changes): array
    {
        if ($changes === []) {
            return $this->preferences->forUser($userId);
        }

        return $this->preferences->save($userId, [
            ...$this->preferences->forUser($userId),
            ...$changes,
        ]);
    }
}
