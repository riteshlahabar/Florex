<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;
use App\Support\Money;

/**
 * Rule 3 is prepaid-only, which means the customer must have agreed to the
 * amount being charged. Placement re-prices from the live variant on purpose,
 * so a price that moved between the quote and the pay button would otherwise be
 * charged silently. The customer re-confirms instead.
 */
class PriceChangedException extends DomainRuleException
{
    private function __construct(
        public readonly Money $expected,
        public readonly Money $actual,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function between(Money $expected, Money $actual): self
    {
        return new self(
            $expected,
            $actual,
            'The total has changed from '.$expected->format().' to '.$actual->format()
            .' since you reviewed your order. Please check the new total and try again.'
        );
    }

    public function errorCode(): string
    {
        return 'PRICE_CHANGED';
    }

    /**
     * Both totals, so a client can show the old and new amount side by side
     * rather than only the message.
     *
     * @return array{code: string, message: string, expected_total: array{paise: int, display: string}, actual_total: array{paise: int, display: string}}
     */
    public function toErrorArray(): array
    {
        return [
            ...parent::toErrorArray(),
            'expected_total' => $this->expected->toArray(),
            'actual_total' => $this->actual->toArray(),
        ];
    }
}
