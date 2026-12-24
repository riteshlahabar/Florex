<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\PaymentMethod;
use Florex\Payments\Support\RazorpayConfig;

/**
 * Which payment methods a customer can choose right now. One rule for the web
 * checkout, the app's quote and placement, so they can never disagree: every
 * order is prepaid through Razorpay (rule 3), open as RazorpayConfig decides.
 */
class PaymentMethods
{
    public function isAvailable(PaymentMethod $method): bool
    {
        return $method === PaymentMethod::Razorpay && RazorpayConfig::isOpen();
    }

    /** Orders are confirmed without taking money (D23); every checkout says so. */
    public function isTestMode(): bool
    {
        return RazorpayConfig::isBypassed();
    }

    /**
     * @return array<int, PaymentMethod>
     */
    public function available(): array
    {
        return array_values(array_filter(PaymentMethod::offered(), $this->isAvailable(...)));
    }
}
