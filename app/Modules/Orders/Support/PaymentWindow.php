<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Models\Order;

/**
 * How long an unpaid order may wait for its payment. One answer for the expiry
 * sweep, Pay now and the `expires_at` clients are told.
 */
class PaymentWindow
{
    public const SETTING = 'orders.payment_window_minutes';

    private const DEFAULT_MINUTES = 15;

    public function __construct(private readonly SettingsRepository $settings) {}

    public function minutes(): int
    {
        return max(1, $this->settings->integer(self::SETTING, self::DEFAULT_MINUTES));
    }

    public function closesAt(Order $order): ?CarbonImmutable
    {
        return $order->placed_at?->toImmutable()->addMinutes($this->minutes());
    }

    public function hasClosed(Order $order): bool
    {
        return $this->closesAt($order)?->isPast() ?? false;
    }
}
