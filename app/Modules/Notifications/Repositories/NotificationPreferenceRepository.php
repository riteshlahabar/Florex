<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use Florex\Notifications\Models\NotificationPreference;

/**
 * Promotional opt-ins. A customer who has never saved any is opted out, so a
 * missing row and a row holding the defaults mean the same thing.
 */
class NotificationPreferenceRepository
{
    public function findForUser(int $userId): ?NotificationPreference
    {
        return NotificationPreference::query()->where('user_id', $userId)->first();
    }

    /**
     * @return array<string, bool>
     */
    public function forUser(int $userId): array
    {
        $preference = $this->findForUser($userId);

        if ($preference === null) {
            return NotificationPreference::DEFAULTS;
        }

        return [
            'promotional_push' => $preference->promotional_push,
            'promotional_email' => $preference->promotional_email,
        ];
    }

    /**
     * @param  array<string, bool>  $attributes
     * @return array<string, bool>
     */
    public function save(int $userId, array $attributes): array
    {
        NotificationPreference::query()->updateOrCreate(['user_id' => $userId], $attributes);

        return $this->forUser($userId);
    }

    public function deleteForUser(int $userId): void
    {
        NotificationPreference::query()->where('user_id', $userId)->delete();
    }
}
