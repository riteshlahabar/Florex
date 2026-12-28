<?php

declare(strict_types=1);

namespace Florex\Offers\Exceptions;

use App\Support\Exceptions\DomainRuleException;
use App\Support\Money;

/**
 * A coupon was refused. The reason is specific so the storefront can show a
 * field-level message rather than a generic rejection.
 */
class CouponInvalidException extends DomainRuleException
{
    public static function unknown(string $code): self
    {
        return new self("Coupon {$code} is not valid.");
    }

    public static function notStarted(): self
    {
        return new self('This coupon is not active yet.');
    }

    public static function expired(): self
    {
        return new self('This coupon has expired.');
    }

    public static function minimumNotMet(Money $minimum): self
    {
        return new self("Add a little more to your cart - this coupon needs a subtotal of {$minimum->format()}.");
    }

    public static function coveredMinimumNotMet(Money $minimum): self
    {
        return new self("This coupon needs {$minimum->format()} of the products it covers in your cart.");
    }

    public static function nothingCovered(): self
    {
        return new self('This coupon does not cover any product in your cart.');
    }

    public static function notForThisCustomer(): self
    {
        return new self('This coupon is not for your type of account.');
    }

    public static function usageLimitReached(): self
    {
        return new self('This coupon has been fully claimed.');
    }

    public static function perUserLimitReached(): self
    {
        return new self('You have already used this coupon.');
    }

    public function errorCode(): string
    {
        return 'COUPON_INVALID';
    }

    public function field(): ?string
    {
        return 'coupon_code';
    }
}
