<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use Florex\Customers\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/**
 * The in-app notification centre, on Laravel's standard `notifications` table.
 *
 * Every read and write here is scoped to the owning customer. `/notifications/{id}`
 * is an IDOR surface: `findForUser` is the guard, and it returns null rather
 * than throwing so the Action can answer 404 instead of a 403 that would
 * confirm the row exists.
 */
class NotificationRepository
{
    public function paginateForUser(int $userId, int $perPage): LengthAwarePaginator
    {
        return $this->scoped($userId)
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage);
    }

    public function unreadCountForUser(int $userId): int
    {
        return $this->scoped($userId)->whereNull('read_at')->count();
    }

    public function findForUser(string $notificationId, int $userId): ?DatabaseNotification
    {
        return $this->scoped($userId)->whereKey($notificationId)->first();
    }

    public function markRead(DatabaseNotification $notification): void
    {
        if ($notification->read_at !== null) {
            return;
        }

        $notification->forceFill(['read_at' => now()])->save();
    }

    /**
     * @return int the number of notifications that were still unread
     */
    public function markAllReadForUser(int $userId): int
    {
        return $this->scoped($userId)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function delete(DatabaseNotification $notification): void
    {
        $notification->delete();
    }

    public function deleteAllForUser(int $userId): void
    {
        $this->scoped($userId)->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(string $type, string $notifiableType, int $notifiableId, array $data): DatabaseNotification
    {
        $notification = new DatabaseNotification;

        $notification->forceFill([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'notifiable_type' => $notifiableType,
            'notifiable_id' => $notifiableId,
            'data' => $data,
            'read_at' => null,
        ])->save();

        return $notification;
    }

    /**
     * @return Builder<DatabaseNotification>
     */
    private function scoped(int $userId): Builder
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', (new User)->getMorphClass())
            ->where('notifiable_id', $userId);
    }
}
