<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Carbon\CarbonImmutable;
use Florex\Delivery\Data\DeliverySchedule;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Exceptions\PinNotServiceableException;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Delivery\Repositories\SlotRepository;

/**
 * The combined guard used by the order path: PIN, date and slot checked in one
 * call, so placement cannot forget one of the three.
 *
 * It does not reserve the slot - it only proves the slot exists and is active.
 * The capacity decision happens under lock in ReserveSlotAction.
 */
class ValidateDeliveryScheduleAction
{
    public function __construct(
        private readonly CheckServiceabilityAction $checkServiceability,
        private readonly ValidateDeliveryDateAction $validateDate,
        private readonly SlotRepository $slots,
    ) {}

    /**
     * @throws PinNotServiceableException
     * @throws DateNotEligibleException
     * @throws SlotUnavailableException
     */
    public function handle(string $pincode, CarbonImmutable $date, int $slotId): DeliverySchedule
    {
        $serviceability = $this->checkServiceability->handle($pincode);

        if (! $serviceability->isServiceable) {
            throw PinNotServiceableException::forPincode($pincode);
        }

        $date = $this->validateDate->handle($date);
        $slot = $this->slots->findActive($slotId);

        if ($slot === null) {
            throw SlotUnavailableException::unknown();
        }

        return new DeliverySchedule($serviceability, $date, $slot);
    }
}
