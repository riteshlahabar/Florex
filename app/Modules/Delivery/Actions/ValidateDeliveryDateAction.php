<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Data\DeliveryLimits;
use Florex\Delivery\Exceptions\DateNotEligibleException;

/**
 * Rule 1 for a single date, as BookingRules decides it. Validated server-side,
 * never only in the date picker.
 */
class ValidateDeliveryDateAction
{
    public function __construct(private readonly LoadBookingRulesAction $rules) {}

    /**
     * @param  DeliveryLimits|null  $limits  the products' own rules; null for the shop's rules alone
     *
     * @throws DateNotEligibleException
     */
    public function handle(CarbonImmutable $date, ?DeliveryLimits $limits = null): CarbonImmutable
    {
        $date = $date->setTimezone(Dates::TIMEZONE)->startOfDay();
        $this->rules->handle($limits ?? DeliveryLimits::none(), $date)->assertDate($date);

        return $date;
    }
}
