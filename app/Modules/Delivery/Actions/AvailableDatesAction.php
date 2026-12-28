<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Data\BookingRules;
use Florex\Delivery\Data\DeliveryLimits;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\SlotBookingRepository;
use Florex\Delivery\Repositories\SlotRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * Rule 1. The selectable dates: every date in the booking window that
 * BookingRules allows for these products, minus any date on which every slot
 * it allows is already full. A date with no slot to book is not offered.
 */
class AvailableDatesAction
{
    public function __construct(
        private readonly LoadBookingRulesAction $rules,
        private readonly SlotRepository $slots,
        private readonly SlotBookingRepository $bookings,
    ) {}

    /**
     * @param  DeliveryLimits|null  $limits  the products' own rules; null for the shop's rules alone
     * @return array<int, array{date: string, iso: string}>
     */
    public function handle(?DeliveryLimits $limits = null): array
    {
        $slots = $this->slots->active();

        if ($slots->isEmpty()) {
            return [];
        }

        $rules = $this->rules->handle($limits ?? DeliveryLimits::none());
        $window = $rules->window;
        $counts = $this->bookings->countsBetween($window->earliest, $window->latest);
        $dates = [];

        for ($date = $window->earliest; $date->lessThanOrEqualTo($window->latest); $date = $date->addDay()) {
            if ($rules->dateRefusal($date) !== null || ! $this->hasOpenSlot($rules, $date, $slots, $counts)) {
                continue;
            }

            $dates[] = [
                'date' => (string) Dates::date($date),
                'iso' => $date->format('Y-m-d'),
            ];
        }

        return $dates;
    }

    /**
     * @param  Collection<int, DeliverySlot>  $slots
     * @param  array<string, int>  $counts
     */
    private function hasOpenSlot(BookingRules $rules, CarbonImmutable $date, Collection $slots, array $counts): bool
    {
        $dateKey = $date->format('Y-m-d');

        return $slots->contains(fn (DeliverySlot $slot): bool => ($counts[$dateKey.':'.$slot->id] ?? 0) < $slot->capacity
            && $rules->slotRefusal($slot, $date) === null);
    }
}
