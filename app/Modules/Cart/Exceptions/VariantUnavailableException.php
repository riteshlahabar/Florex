<?php

declare(strict_types=1);

namespace Florex\Cart\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * The variant is inactive, its product is inactive, or it no longer exists -
 * so it can be neither added to a cart nor ordered.
 */
class VariantUnavailableException extends DomainRuleException
{
    public static function forVariant(int $variantId): self
    {
        return new self("That option is no longer available (variant {$variantId}).");
    }

    public static function named(string $name): self
    {
        return new self("{$name} is no longer available. Please remove it from your cart.");
    }

    public function errorCode(): string
    {
        return 'VARIANT_UNAVAILABLE';
    }

    public function field(): ?string
    {
        return 'product_variant_id';
    }
}
