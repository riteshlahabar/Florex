<?php

declare(strict_types=1);

namespace Florex\Catalog\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Not enough available stock (stock minus what other orders are holding) for
 * the quantity asked for. Raised on the server whatever the client showed.
 */
class OutOfStockException extends DomainRuleException
{
    public function __construct(string $message, public readonly int $available = 0)
    {
        parent::__construct($message);
    }

    public static function for(string $name, int $available): self
    {
        return new self(
            $available <= 0
                ? "{$name} is out of stock."
                : "Only {$available} of {$name} left. Please reduce the quantity.",
            max(0, $available),
        );
    }

    public function errorCode(): string
    {
        return 'OUT_OF_STOCK';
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
        return [...parent::toErrorArray(), 'available' => $this->available];
    }
}
