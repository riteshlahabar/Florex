<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * How the customer pays. Razorpay orders confirm themselves once the payment
 * is verified; COD orders wait for an admin and are paid only when the cash is
 * collected.
 */
enum PaymentMethod: string
{
    case Razorpay = 'razorpay';
    case Cod = 'cod';

    public function label(): string
    {
        return match ($this) {
            self::Razorpay => 'Online (Razorpay)',
            self::Cod => 'Cash on delivery',
        };
    }
}
