<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\NotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * A page of the customer's notification centre, newest first.
 *
 * Scoped to the caller in the repository - a notification centre is not a
 * resource anyone may list for anyone else. `per_page` is capped by the same
 * config the rest of the API pages on.
 */
class ListNotificationsAction
{
    public function __construct(private readonly NotificationRepository $notifications) {}

    public function handle(int $userId, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->notifications->paginateForUser($userId, $this->perPage($perPage));
    }

    private function perPage(?int $requested): int
    {
        $default = (int) config('api.pagination.per_page');
        $max = (int) config('api.pagination.max_per_page');

        if ($requested === null || $requested < 1) {
            return $default;
        }

        return min($requested, $max);
    }
}
