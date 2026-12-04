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
