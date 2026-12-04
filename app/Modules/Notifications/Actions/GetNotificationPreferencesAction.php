<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationPreferenceRepository;

/**
 * The customer's promotional opt-ins.
 *
 * A customer who has never saved any gets the defaults, so the app never has to
 * treat "no preferences yet" as a separate state.
 */
class GetNotificationPreferencesAction
{
    public function __construct(private readonly NotificationPreferenceRepository $preferences) {}

    /**
     * @return array<string, bool>
     */
    public function handle(int $userId): array
    {
        return $this->preferences->forUser($userId);
    }
}
