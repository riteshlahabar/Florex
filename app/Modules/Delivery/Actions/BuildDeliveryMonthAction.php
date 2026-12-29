<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Data\DeliveryWindow;
use Florex\Delivery\Data\SlotAvailability;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\Admin\BlackoutDateAdminRepository;
use Florex\Delivery\Repositories\SlotBookingRepository;
use Florex\Delivery\Repositories\SlotClosureRepository;
use Florex\Delivery\Repositories\SlotRepository;
use Florex\Delivery\Support\SlotDateRange;

/**
 * One month of the delivery calendar: for each day, every open slot's
 * bookings against its capacity, and whether the day is blacked out.
 *
 * Four queries for the whole month (slots, counters, blackouts, closed slots) -
 * never one per day.
 */
final class BuildDeliveryMonthAction
{
    public function __construct(
        private readonly SlotRepository $slots,
        private readonly SlotBookingRepository $bookings,
        private readonly BlackoutDateAdminRepository $blackouts,
        private readonly SlotClosureRepository $closures,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @return array{
     *     month: CarbonImmutable,
     *     weeks: array<int, array<int, array{date: CarbonImmutable, today: bool, past: bool, blackout: string|null, weekday_off: bool, slots: array<int, SlotAvailability>}|null>>
     * }
     */
    public function handle(CarbonImmutable $month): array
    {
        $first = $month->startOfMonth();
        $last = $month->endOfMonth()->startOfDay();
        $today = Dates::today();

        $window = DeliveryWindow::fromSettings($this->settings);
        $slots = $this->slots->active();
        $counts = $this->bookings->countsBetween($first, $last);
        $blackouts = $this->blackouts->reasonsBetween($first, $last);
        $closures = $this->closures->betweenKeyed($first, $last);

        // Monday-first weeks; null pads the days outside the month.
        $cells = array_fill(0, $first->dayOfWeekIso - 1, null);

        for ($date = $first; $date->lte($last); $date = $date->addDay()) {
            $key = $date->format('Y-m-d');
            $daySlots = [];

            foreach ($slots->filter(fn (DeliverySlot $slot): bool => SlotDateRange::covers($slot, $date)) as $slot) {
                $daySlots[] = new SlotAvailability(
                    $slot->id, $slot->label, $date, (int) $slot->capacity,
                    $counts[$key.':'.$slot->id] ?? 0, $closures[$key.':'.$slot->id] ?? null,
                );
            }

            $cells[] = [
                'date' => $date,
                'today' => $date->equalTo($today),
                'past' => $date->lt($today),
                'blackout' => array_key_exists($key, $blackouts) ? $blackouts[$key] : null,
                'weekday_off' => ! $window->isDeliveryDay($date),
                'slots' => $daySlots,
            ];
        }

        $cells = array_pad($cells, (int) (ceil(count($cells) / 7) * 7), null);

        return ['month' => $first, 'weeks' => array_chunk($cells, 7)];
    }
}
