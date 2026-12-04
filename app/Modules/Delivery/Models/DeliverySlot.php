<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use Florex\Delivery\Database\Factories\DeliverySlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['label', 'start_time', 'end_time', 'capacity', 'sort_order', 'is_active'])]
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
