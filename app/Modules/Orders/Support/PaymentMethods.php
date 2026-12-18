<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Actions\PlaceOrderAction;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Payments\Support\RazorpayConfig;

/**
 * Which payment methods a customer can choose right now. One rule for the web
 * checkout, the app's quote and placement, so they can never disagree: online
 * payment needs RAZORPAY_ENABLED=true and the keys (see RazorpayConfig), cash
 * on delivery needs its setting on.
 */
class PaymentMethods
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function isAvailable(PaymentMethod $method): bool
    {
        return match ($method) {
            PaymentMethod::Razorpay => RazorpayConfig::isConfigured(),
            PaymentMethod::Cod => $this->settings->boolean(PlaceOrderAction::COD_SETTING, true),
        };
    }

    /**
     * @return array<int, PaymentMethod>
     */
    public function available(): array
    {
        return array_values(array_filter(PaymentMethod::cases(), $this->isAvailable(...)));
    }
}
