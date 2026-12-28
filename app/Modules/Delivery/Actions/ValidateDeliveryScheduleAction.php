<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Data\DeliveryLimits;
use Florex\Delivery\Data\DeliverySchedule;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Exceptions\PinNotServiceableException;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Delivery\Repositories\SlotRepository;

/**
 * The combined guard used by the order path: PIN, date and slot checked in one
 * call, so placement cannot forget one of the three.
 *
 * The products are asked for on purpose: whoever books must say what is being
 * delivered, so no path can skip their lead time and dates.
 *
 * It does not reserve the slot - it only proves the slot exists, is active and
 * takes bookings on that date (BookingRules).
 * The capacity decision happens under lock in ReserveSlotAction.
 */
class ValidateDeliveryScheduleAction
{
    public function __construct(
        private readonly CheckServiceabilityAction $checkServiceability,
        private readonly LoadBookingRulesAction $rules,
        private readonly SlotRepository $slots,
    ) {}

    /**
     * @throws PinNotServiceableException
     * @throws DateNotEligibleException
     * @throws SlotUnavailableException
     */
    public function handle(string $pincode, CarbonImmutable $date, int $slotId, DeliveryLimits $limits): DeliverySchedule
    {
        $serviceability = $this->checkServiceability->handle($pincode);

        if (! $serviceability->isServiceable) {
            throw PinNotServiceableException::forPincode($pincode);
        }

        $date = $date->setTimezone(Dates::TIMEZONE)->startOfDay();
        $rules = $this->rules->handle($limits, $date);
        $rules->assertDate($date);

        $slot = $this->slots->findActive($slotId);

        if ($slot === null) {
            throw SlotUnavailableException::unknown();
        }

        // Refused whatever the client sent - the slot lists never offered it there.
        $rules->assertSlot($slot, $date);

        return new DeliverySchedule($serviceability, $date, $slot);
    }
}
