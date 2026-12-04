<?php

declare(strict_types=1);

namespace Florex\Notifications\Models;

use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A row rather than a delayed queue job, so cancelling an order reliably stops
 * its day-before reminder.
 */
#[Fillable(['event', 'order_id', 'send_at', 'sent_at', 'cancelled_at'])]
class ScheduledNotification extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'send_at' => 'datetime',
            'sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
