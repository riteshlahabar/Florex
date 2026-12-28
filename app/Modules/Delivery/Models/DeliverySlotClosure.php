<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One slot that takes no bookings on one date.
 */
#[Fillable(['date', 'delivery_slot_id'])]
class DeliverySlotClosure extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /** @return BelongsTo<DeliverySlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(DeliverySlot::class, 'delivery_slot_id');
    }
}
