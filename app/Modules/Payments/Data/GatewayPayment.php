<?php

declare(strict_types=1);

namespace Florex\Payments\Data;

/**
 * A payment as Razorpay reports it, from its API or a signed webhook.
 */
final readonly class GatewayPayment
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public string $orderId,
        public int $amountPaise,
        public string $currency,
        public string $status,
        public ?string $method,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $entity
     */
    public static function fromArray(array $entity): self
    {
        return new self(
            id: (string) ($entity['id'] ?? ''),
            orderId: (string) ($entity['order_id'] ?? ''),
            amountPaise: (int) ($entity['amount'] ?? 0),
            currency: (string) ($entity['currency'] ?? ''),
            status: (string) ($entity['status'] ?? ''),
            method: isset($entity['method']) ? (string) $entity['method'] : null,
            raw: $entity,
        );
    }

    /** Only a captured payment is money FLOREX has. */
    public function isCaptured(): bool
    {
        return $this->status === 'captured';
    }

    /** Taken from the customer but not captured yet; Razorpay does that shortly. */
    public function isAuthorized(): bool
    {
        return $this->status === 'authorized';
    }
}
