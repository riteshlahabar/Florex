<?php

declare(strict_types=1);

namespace Florex\Catalog\Exceptions;

use App\Support\Exceptions\DomainRuleException;
use Florex\Catalog\Support\QuantityRule;

/**
 * The quantity is under the variant's minimum or between two steps. Raised on
 * the server whatever the client showed.
 */
class QuantityNotAllowedException extends DomainRuleException
{
    public function __construct(string $message, private readonly QuantityRule $rule)
    {
        parent::__construct($message);
    }

    public static function for(string $product, QuantityRule $rule, int $alreadyInCart = 0): self
    {
        $already = $alreadyInCart > 0 ? " You already have {$alreadyInCart} in your cart." : '';

        return new self("Please choose another quantity of {$product}. {$rule->describe()}{$already}", $rule);
    }

    public function errorCode(): string
    {
        return 'QUANTITY_NOT_ALLOWED';
    }

    public function field(): ?string
    {
        return 'quantity';
    }

    /**
     * @return array<string, mixed>
     */
    public function toErrorArray(): array
    {
        return [...parent::toErrorArray(), ...$this->rule->toApi()];
    }
}
