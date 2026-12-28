<?php

declare(strict_types=1);

namespace Florex\Delivery\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Rule 1: the delivery date breaks the notice, the cut-off, the advance window,
 * the delivery weekdays, a blackout date or a product's own rules.
 */
class DateNotEligibleException extends DomainRuleException
{
    public static function tooSoon(int $minLeadDays): self
    {
        return new self(
            $minLeadDays === 1
                ? 'We take advance bookings only - please choose a date from tomorrow onwards.'
                : "We take advance bookings only - please choose a date at least {$minLeadDays} days ahead."
        );
    }

    public static function tooFar(int $maxAdvanceDays): self
    {
        return new self("Please choose a delivery date within the next {$maxAdvanceDays} days.");
    }

    public static function blackedOut(string $date): self
    {
        return new self("We are not delivering on {$date}. Please choose another date.");
    }

    public static function afterCutoff(string $earliest): self
    {
        return new self("Today's order time has passed - please choose a date from {$earliest} onwards.");
    }

    public static function notADeliveryDay(string $weekday): self
    {
        return new self("We do not deliver on a {$weekday}. Please choose another date.");
    }

    public static function productNeedsNotice(string $product, string $earliest): self
    {
        return new self("{$product} needs more time to prepare - please choose a date from {$earliest} onwards.");
    }

    public static function productNotOnDate(string $product, string $date): self
    {
        return new self("{$product} cannot be delivered on {$date}. Please choose another date.");
    }

    public function errorCode(): string
    {
        return 'DATE_NOT_ELIGIBLE';
    }

    public function field(): ?string
    {
        return 'delivery_date';
    }
}
