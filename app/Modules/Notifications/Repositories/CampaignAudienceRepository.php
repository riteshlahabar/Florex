<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\DeviceToken;
use Florex\Customers\Models\User;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Models\NotificationPreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Who a campaign goes to: approved, active customers who said yes to a channel
 * and can be reached on it. Approved only, because what staff write may name a
 * price (rule D21).
 */
class CampaignAudienceRepository
{
    /**
     * The next customers after an id. An id and not a page number: somebody who
     * unsubscribes meanwhile must not move others past the reader.
     *
     * @param  array<int, NotificationChannel>  $channels
     * @return Collection<int, User>
     */
    public function after(int $userId, array $channels, int $limit): Collection
    {
        return $this->reachable($channels)
            ->where('users.id', '>', $userId)
            ->withExists('deviceTokens')
            ->orderBy('users.id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<int, NotificationChannel>  $channels
     */
    public function count(array $channels): int
    {
        return $this->reachable($channels)->count();
    }

    /**
     * @param  array<int, NotificationChannel>  $channels
     * @return Builder<User>
     */
    private function reachable(array $channels): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved)
            ->where(function (Builder $any) use ($channels): void {
                // No channel, nobody.
                $any->whereRaw('1 = 0');

                if (in_array(NotificationChannel::Fcm, $channels, true)) {
                    $any->orWhere(fn (Builder $push) => $push
                        ->whereIn('users.id', NotificationPreference::query()->select('user_id')->where('promotional_push', true))
                        ->whereIn('users.id', DeviceToken::query()->select('user_id')));
                }

                if (in_array(NotificationChannel::Mail, $channels, true)) {
                    $any->orWhere(fn (Builder $mail) => $mail
                        ->whereIn('users.id', NotificationPreference::query()->select('user_id')->where('promotional_email', true))
                        ->whereNotNull('users.email')
                        ->where('users.email', '<>', ''));
                }
            });
    }
}
