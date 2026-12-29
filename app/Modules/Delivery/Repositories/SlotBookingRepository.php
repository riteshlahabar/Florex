<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use DateTimeInterface;
use Florex\Delivery\Models\SlotBooking;
use Illuminate\Database\Eloquent\Builder;

/**
 * The capacity counter. Availability is always read live - never from cache -
 * because a cached count would let two customers both see the last place free.
 */
class SlotBookingRepository
{
    /**
     * Booked counts for one date, keyed by slot id.
     *
     * @return array<int, int>
     */
    public function countsForDate(DateTimeInterface $date): array
    {
        return SlotBooking::query()
            ->whereDate('date', $date->format('Y-m-d'))
            ->pluck('booked_count', 'delivery_slot_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    /**
     * Booked counts across a window, keyed 'yyyy-mm-dd:slot_id'.
     *
     * @return array<string, int>
     */
    public function countsBetween(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return SlotBooking::query()
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->get(['date', 'delivery_slot_id', 'booked_count'])
            ->mapWithKeys(fn (SlotBooking $booking): array => [
                $booking->date->format('Y-m-d').':'.$booking->delivery_slot_id => $booking->booked_count,
            ])
            ->all();
    }

    /**
     * The counter row for this date and slot, locked for the rest of the
     * transaction. Created first if it does not exist yet; a concurrent creator
     * then waits for the first one instead of failing.
     *
     * Must be called inside a transaction - the lock means nothing outside one.
     */
    public function lockForUpdate(DateTimeInterface $date, int $slotId): SlotBooking
    {
        // Looked for without a lock: locking a row that is not there yet locks
        // the space around it, and two first orders of a day would block each other.
        if (! $this->at($date, $slotId)->exists()) {
            SlotBooking::query()->upsert(
                [['date' => self::day($date), 'delivery_slot_id' => $slotId, 'booked_count' => 0]],
                ['date', 'delivery_slot_id'],
                ['delivery_slot_id'],
            );
        }

        return $this->at($date, $slotId)->lockForUpdate()->firstOrFail();
    }

    public function increment(SlotBooking $booking): void
    {
        $booking->increment('booked_count');
    }

    /**
     * Release a place. Guarded so a double release can never take the counter
     * negative and make a full slot look bookable.
     */
    public function decrement(SlotBooking $booking): void
    {
        if ($booking->booked_count > 0) {
            $booking->decrement('booked_count');
        }
    }

    public function find(DateTimeInterface $date, int $slotId): ?SlotBooking
    {
        return $this->at($date, $slotId)->first();
    }

    /**
     * Compared as stored, not with `whereDate`: that cannot use the unique index,
     * so a lock would take the rows of other dates too.
     *
     * @return Builder<SlotBooking>
     */
    private function at(DateTimeInterface $date, int $slotId): Builder
    {
        return SlotBooking::query()->where('date', self::day($date))->where('delivery_slot_id', $slotId);
    }

    private static function day(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d').' 00:00:00';
    }
}
