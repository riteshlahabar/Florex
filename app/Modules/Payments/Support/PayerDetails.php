<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

/**
 * The parts of a stored Razorpay answer that say who paid. Ids, amounts, bank
 * references and dates are not among them: a refund or a dispute needs those.
 */
final class PayerDetails
{
    private const array KEYS = ['email', 'contact', 'vpa', 'upi', 'card', 'card_id', 'customer_id', 'token_id', 'customer_details'];

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public static function removedFrom(array $payload): array
    {
        $kept = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && in_array($key, self::KEYS, true)) {
                continue;
            }

            $kept[$key] = is_array($value) ? self::removedFrom($value) : $value;
        }

        return $kept;
    }

    private function __construct() {}
}
