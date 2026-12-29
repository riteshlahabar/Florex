<?php

declare(strict_types=1);

namespace Florex\Delivery\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Rule 4: the slot is full, closed, too soon, inactive, or not a slot at all. Thrown from inside
 * the locked section of the order transaction, so the last place goes to exactly
 * one of two simultaneous checkouts.
 */
class SlotUnavailableException extends DomainRuleException
{
    public static function full(string $label): self
    {
        return new self("The {$label} slot is fully booked for that date. Please choose another slot.");
    }

    public static function notOnDate(string $label, string $date): self
    {
        return new self("The {$label} slot is not available on {$date}. Please choose another slot or date.");
    }

    public static function tooSoon(string $label, int $hours): self
    {
        $notice = $hours === 1 ? "1 hour's" : "{$hours} hours'";

        return new self("The {$label} slot needs {$notice} notice. Please choose a later slot or date.");
    }

    public static function unknown(): self
    {
        return new self('Please choose a delivery time slot.');
    }

    public function errorCode(): string
    {
        return 'SLOT_UNAVAILABLE';
    }

    public function field(): ?string
    {
        return 'delivery_slot_id';
    }
}
