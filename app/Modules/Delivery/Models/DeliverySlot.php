<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use Carbon\CarbonImmutable;
use Florex\Delivery\Database\Factories\DeliverySlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * `available_from` / `available_until` are IST calendar dates; null means the
 * slot runs from / until any date. See `Support\SlotDateRange`.
 *
 * @property CarbonImmutable|null $available_from
 * @property CarbonImmutable|null $available_until
 */
#[Fillable(['label', 'start_time', 'end_time', 'available_from', 'available_until', 'capacity', 'sort_order', 'is_active'])]
#[UseFactory(DeliverySlotFactory::class)]
class DeliverySlot extends Model
{
    /** @use HasFactory<DeliverySlotFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'available_from' => 'immutable_date',
            'available_until' => 'immutable_date',
            'capacity' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<SlotBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(SlotBooking::class);
    }
}
