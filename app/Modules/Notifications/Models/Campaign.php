<?php

declare(strict_types=1);

namespace Florex\Notifications\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Notifications\Enums\CampaignStatus;
use Florex\Notifications\Enums\NotificationChannel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * One message to every customer who asked for offers. `status`, `sent_by` and
 * `started_at` are not mass assignable: only sending it sets them.
 *
 * @property Collection<int, NotificationChannel> $channels
 */
#[Fillable(['title', 'message', 'channels'])]
class Campaign extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channels' => AsEnumCollection::of(NotificationChannel::class),
            'status' => CampaignStatus::class,
            'started_at' => 'datetime',
        ];
    }

    /**
     * Each message of it: one per customer and channel.
     *
     * @return HasMany<NotificationLog, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'sent_by');
    }
}
