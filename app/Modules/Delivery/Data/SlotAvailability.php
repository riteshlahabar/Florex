<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

use App\Support\Dates;
use Carbon\CarbonImmutable;

/**
 * One slot on one date, with the places left. Read live from the counter, never
 * from cache.
 */
final readonly class SlotAvailability
{
    public function __construct(
        public int $slotId,
        public string $label,
        public CarbonImmutable $date,
        public int $capacity,
        public int $bookedCount,
        /** The closure of this slot on this date; null when it is open. Staff screens only. */
        public ?int $closureId = null,
    ) {}

    public function remaining(): int
    {
        return max(0, $this->capacity - $this->bookedCount);
    }

    public function isAvailable(): bool
    {
        return $this->remaining() > 0;
    }

    /**
     * Booked to at least `$percent` of capacity but not yet full - the amber
     * state on the admin calendar and the trigger for the near-capacity alert.
     */
    public function isNearlyFull(int $percent): bool
    {
        return $this->isAvailable() && $this->bookedCount * 100 >= $this->capacity * $percent;
    }

    /**
     * 'closed' (capacity 0, or closed for this date), 'full', 'near' or 'open'.
     */
    public function level(int $nearPercent): string
    {
        return match (true) {
            $this->capacity === 0 || $this->closureId !== null => 'closed',
            ! $this->isAvailable() => 'full',
            $this->isNearlyFull($nearPercent) => 'near',
            default => 'open',
        };
    }

    /**
     * @return array{slot_id: int, label: string, date: string, remaining: int, is_available: bool}
     */
    public function toArray(): array
    {
        return [
            'slot_id' => $this->slotId,
            'label' => $this->label,
            'date' => (string) Dates::date($this->date),
            'remaining' => $this->remaining(),
            'is_available' => $this->isAvailable(),
        ];
    }
}
