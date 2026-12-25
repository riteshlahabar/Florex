<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\DeliveryStaff;
use Florex\Orders\Enums\DeliveryFailureReason;
use Florex\Orders\Enums\DeliveryOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One delivery attempt and what came of it: the proof of delivery, or the reason
 * it failed. The date, slot and person are those of the attempt, not of the
 * order now. Staff only: the remarks never reach a customer page or the API.
 */
#[Fillable([
    'order_id', 'delivery_staff_id', 'delivery_date', 'delivery_slot_id', 'outcome',
    'failure_reason', 'received_by', 'remarks', 'attempted_at', 'recorded_by',
])]
class DeliveryAttempt extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'outcome' => DeliveryOutcome::class,
            'failure_reason' => DeliveryFailureReason::class,
            'attempted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<DeliveryStaff, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(DeliveryStaff::class, 'delivery_staff_id');
    }

    /** @return BelongsTo<DeliverySlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(DeliverySlot::class, 'delivery_slot_id');
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'recorded_by');
    }
}
