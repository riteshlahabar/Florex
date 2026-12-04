<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The capacity counter row for one date and slot. It is read and incremented
 * under lockForUpdate() inside the order transaction - never counted from orders.
 */
#[Fillable(['date', 'delivery_slot_id', 'booked_count'])]
class SlotBooking extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'booked_count' => 'integer',
        ];
    }

    /** @return BelongsTo<DeliverySlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(DeliverySlot::class, 'delivery_slot_id');
    }
}
