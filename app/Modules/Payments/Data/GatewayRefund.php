<?php

declare(strict_types=1);

namespace Florex\Payments\Data;

/**
 * A refund as Razorpay reports it: pending, processed or failed.
 */
final readonly class GatewayRefund
{
    public function __construct(
        public string $id,
        public string $paymentId,
        public int $amountPaise,
        public string $status,
    ) {}

    /**
     * @param  array<string, mixed>  $entity
     */
    public static function fromArray(array $entity): self
    {
        return new self(
            id: (string) ($entity['id'] ?? ''),
            paymentId: (string) ($entity['payment_id'] ?? ''),
            amountPaise: (int) ($entity['amount'] ?? 0),
            status: (string) ($entity['status'] ?? ''),
        );
    }
}
