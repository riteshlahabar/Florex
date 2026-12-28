<?php

declare(strict_types=1);

namespace Florex\Notifications\Models;

use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationLogStatus;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The audit trail for whether a customer was actually told, and - through the
 * unique idempotency_key - what makes a queue retry safe.
 */
#[Fillable([
    'event', 'channel', 'notifiable_type', 'notifiable_id', 'order_id', 'campaign_id',
    'status', 'provider_message_id', 'error', 'idempotency_key', 'sent_at',
])]
class NotificationLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'status' => NotificationLogStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
