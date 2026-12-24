<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * How an order is paid. Every order is prepaid through Razorpay and confirms
 * itself once the payment is verified. `cod` only labels orders placed before
 * cash on delivery was removed (D22); it is never offered or accepted.
 */
enum PaymentMethod: string
{
    case Razorpay = 'razorpay';
    case Cod = 'cod';

    /**
     * What a new order may be paid with, whether or not it is set up.
     *
     * @return array<int, self>
     */
    public static function offered(): array
    {
        return [self::Razorpay];
    }

    public function label(): string
    {
        return match ($this) {
            self::Razorpay => 'Online (Razorpay)',
            self::Cod => 'Cash on delivery',
        };
    }
}
