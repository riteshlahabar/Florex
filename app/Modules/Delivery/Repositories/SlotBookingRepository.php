<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use DateTimeInterface;
use Florex\Delivery\Models\SlotBooking;
use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;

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
     * loses the unique constraint race and then simply locks the winning row.
     *
     * Must be called inside a transaction - the lock means nothing outside one.
     */
    public function lockForUpdate(DateTimeInterface $date, int $slotId): SlotBooking
    {
        $locked = $this->selectForUpdate($date, $slotId);

        if ($locked instanceof SlotBooking) {
            return $locked;
        }

        try {
            SlotBooking::query()->create([
                'date' => $date->format('Y-m-d'),
                'delivery_slot_id' => $slotId,
                'booked_count' => 0,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Another checkout created the row first; fall through and lock theirs.
        }

        $locked = $this->selectForUpdate($date, $slotId);

        if (! $locked instanceof SlotBooking) {
            throw new RuntimeException('Slot counter row could not be locked.');
        }

        return $locked;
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
        return SlotBooking::query()
            ->whereDate('date', $date->format('Y-m-d'))
            ->where('delivery_slot_id', $slotId)
            ->first();
    }

    private function selectForUpdate(DateTimeInterface $date, int $slotId): ?SlotBooking
    {
        return SlotBooking::query()
            ->whereDate('date', $date->format('Y-m-d'))
            ->where('delivery_slot_id', $slotId)
            ->lockForUpdate()
            ->first();
    }
}
