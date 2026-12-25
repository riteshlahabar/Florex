<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use App\Support\Analytics\AnalyticsEvent;
use Florex\Customers\Support\PriceAccess;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderItem;

/**
 * The purchase, as Google Analytics is told about it: a paid order only, never a
 * test payment, once per browser. Nothing about the customer or the address.
 */
class OrderAnalytics
{
    public function __construct(private readonly PriceAccess $access) {}

    public function purchase(Order $order, bool $isTestPayment): ?AnalyticsEvent
    {
        if ($order->payment_status !== PaymentStatus::Paid || $isTestPayment || ! $this->access->visible()) {
            return null;
        }

        return new AnalyticsEvent('purchase', array_filter([
            'transaction_id' => $order->order_number,
            'currency' => 'INR',
            'value' => AnalyticsEvent::amount($order->total_paise),
            'tax' => AnalyticsEvent::amount($order->tax_paise),
            'shipping' => AnalyticsEvent::amount($order->delivery_charge_paise),
            'coupon' => $order->coupon?->code,
            'items' => $order->items->map(fn (OrderItem $item): array => array_filter([
                'item_id' => $item->sku,
                'item_name' => $item->product_name,
                'item_variant' => $item->variant_name,
                'price' => AnalyticsEvent::amount($item->unit_price_paise),
                'quantity' => $item->quantity,
            ]))->values()->all(),
        ]), once: 'purchase:'.$order->order_number, forever: true);
    }
}
