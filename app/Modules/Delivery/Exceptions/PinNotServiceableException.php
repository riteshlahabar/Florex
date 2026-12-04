<?php

declare(strict_types=1);

namespace Florex\Delivery\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Rule 2: the PIN code is not one of the configured Nashik PIN codes, or an
 * admin has suspended it.
 */
class PinNotServiceableException extends DomainRuleException
{
    public static function forPincode(string $pincode): self
    {
        return new self("We do not deliver to PIN code {$pincode} yet.");
    }

    public function errorCode(): string
    {
        return 'PIN_NOT_SERVICEABLE';
    }

    public function field(): ?string
    {
        return 'pincode';
    }
}
