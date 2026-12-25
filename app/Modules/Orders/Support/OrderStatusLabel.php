<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderStatus;
use Illuminate\Support\Str;

/**
 * An order status in words, for every place a person reads one.
 *
 * The owner's wording (`orders.status_label.*` in Settings) wins. When that row
 * is missing or blank - a database seeded before the status existed - the
 * wording below is shown instead, never the stored code.
 */
final class OrderStatusLabel
{
    public const string SETTING_PREFIX = 'orders.status_label.';

    /**
     * Shipped wording; ContentSettingsSeeder seeds the settings from it.
     *
     * paid, preparing, out_for_delivery, payment_failed and refunded are retired
     * order statuses, kept so status history written before the order/payment
     * split still reads in words. awaiting_confirmation must never read as
     * confirmed - business rule 5.
     *
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'pending_payment' => 'Awaiting payment',
        'paid' => 'Payment received',
        'awaiting_confirmation' => 'Order received - awaiting FLOREX confirmation',
        'confirmed' => 'Confirmed by FLOREX',
        'processing' => 'Processing',
        'quality_check' => 'Quality check',
        'packed' => 'Packed',
        'delivery_assigned' => 'Delivery assigned',
        'dispatched' => 'Dispatched',
        'delivery_failed' => 'Delivery failed',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
        'rejected' => 'Could not be accepted',
        'cancelled' => 'Cancelled',
        'expired' => 'Payment not completed',
        'preparing' => 'Being prepared',
        'out_for_delivery' => 'Out for delivery',
        'payment_failed' => 'Payment failed',
        'refunded' => 'Refunded',
    ];

    /**
     * History rows hold plain strings, including retired statuses, so a string
     * is accepted as well as the enum.
     */
    public static function for(OrderStatus|string $status): string
    {
        $value = $status instanceof OrderStatus ? $status->value : $status;

        return setting(self::SETTING_PREFIX.$value) ?: (self::DEFAULTS[$value] ?? Str::ucfirst(str_replace('_', ' ', $value)));
    }

    private function __construct() {}
}
