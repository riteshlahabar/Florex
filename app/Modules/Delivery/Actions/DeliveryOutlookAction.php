<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Data\SlotAvailability;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\Admin\BlackoutDateAdminRepository;
use Florex\Delivery\Repositories\SlotBookingRepository;
use Florex\Delivery\Repositories\SlotRepository;
use Florex\Delivery\Support\SlotDateRange;

/**
 * The next few delivery days, slot by slot - the dashboard's "upcoming
 * deliveries" and "slots running low" panels.
 */
final class DeliveryOutlookAction
{
    public function __construct(
        private readonly SlotRepository $slots,
        private readonly SlotBookingRepository $bookings,
        private readonly BlackoutDateAdminRepository $blackouts,
    ) {}

    /**
     * @return array<int, array{date: CarbonImmutable, blackout: bool, slots: array<int, SlotAvailability>}>
     */
    public function handle(int $days = 3): array
    {
        $first = Dates::today();
        $last = $first->addDays($days - 1);

        $slots = $this->slots->active();
        $counts = $this->bookings->countsBetween($first, $last);
        $blackouts = $this->blackouts->reasonsBetween($first, $last);

        $outlook = [];
        for ($date = $first; $date->lte($last); $date = $date->addDay()) {
            $key = $date->format('Y-m-d');
            $daySlots = [];

            foreach ($slots->filter(fn (DeliverySlot $slot): bool => SlotDateRange::covers($slot, $date)) as $slot) {
                $daySlots[] = new SlotAvailability(
                    $slot->id, $slot->label, $date, (int) $slot->capacity, $counts[$key.':'.$slot->id] ?? 0,
                );
            }

            $outlook[] = ['date' => $date, 'blackout' => array_key_exists($key, $blackouts), 'slots' => $daySlots];
        }

        return $outlook;
    }
}
