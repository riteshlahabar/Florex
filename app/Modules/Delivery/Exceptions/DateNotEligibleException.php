<?php

declare(strict_types=1);

namespace Florex\Delivery\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Rule 1: the delivery date breaks the minimum lead time, falls outside the
 * advance window, or is a blackout date.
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

    public function errorCode(): string
    {
        return 'DATE_NOT_ELIGIBLE';
    }

    public function field(): ?string
    {
        return 'delivery_date';
    }
}
