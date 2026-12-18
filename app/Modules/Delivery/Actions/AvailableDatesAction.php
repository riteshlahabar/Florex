<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Data\DeliveryWindow;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\BlackoutDateRepository;
use Florex\Delivery\Repositories\SlotBookingRepository;
use Florex\Delivery\Repositories\SlotRepository;
use Florex\Delivery\Support\SlotDateRange;
use Illuminate\Database\Eloquent\Collection;

/**
 * Rule 1. The selectable dates: from today plus the minimum lead time to today
 * plus the advance window, minus blackout dates and minus any date on which
 * every slot is already full - counting only the slots whose date range
 * covers that date. A date no slot runs on is not offered.
 */
class AvailableDatesAction
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly SlotRepository $slots,
        private readonly SlotBookingRepository $bookings,
        private readonly BlackoutDateRepository $blackoutDates,
    ) {}

    /**
     * @return array<int, array{date: string, iso: string}>
     */
    public function handle(): array
    {
        $window = DeliveryWindow::fromSettings($this->settings);
        $slots = $this->slots->active();

        if ($slots->isEmpty()) {
            return [];
        }

        $blackedOut = $this->blackoutDates->betweenKeyed($window->earliest, $window->latest);
        $counts = $this->bookings->countsBetween($window->earliest, $window->latest);
        $dates = [];

        for ($date = $window->earliest; $date->lessThanOrEqualTo($window->latest); $date = $date->addDay()) {
            $key = $date->format('Y-m-d');

            if (isset($blackedOut[$key]) || $this->isFullyBooked($date, $slots, $counts)) {
                continue;
            }

            $dates[] = [
                'date' => (string) Dates::date($date),
                'iso' => $key,
            ];
        }

        return $dates;
    }

    /**
     * @param  Collection<int, DeliverySlot>  $slots
     * @param  array<string, int>  $counts
     */
    private function isFullyBooked(CarbonImmutable $date, Collection $slots, array $counts): bool
    {
        $dateKey = $date->format('Y-m-d');

        foreach ($slots as $slot) {
            if (SlotDateRange::covers($slot, $date) && ($counts[$dateKey.':'.$slot->id] ?? 0) < $slot->capacity) {
                return false;
            }
        }

        return true;
    }
}
