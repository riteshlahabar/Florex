<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\PaymentMethod;
use Florex\Payments\Support\RazorpayConfig;

/**
 * Which payment methods a customer can choose right now. One rule for the web
 * checkout, the app's quote and placement, so they can never disagree: every
 * order is prepaid through Razorpay (rule 3), which needs RAZORPAY_ENABLED=true
 * and the keys (see RazorpayConfig).
 */
class PaymentMethods
{
    public function isAvailable(PaymentMethod $method): bool
    {
        return $method === PaymentMethod::Razorpay && RazorpayConfig::isConfigured();
    }

    /**
     * @return array<int, PaymentMethod>
     */
    public function available(): array
    {
        return array_values(array_filter(PaymentMethod::offered(), $this->isAvailable(...)));
    }
}
