<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Resources;

use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Orders\Support\OrderPaymentLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Where an order's payment stands, as the server knows it. Small on purpose:
 * the app polls it while a payment is being checked.
 *
 * @mixin Order
 */
final class PaymentStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'status' => $this->status->apiValue(),
            'status_label' => OrderAwaitsPayment::label($this->resource),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => OrderPaymentLabel::for($this->resource),
            'is_awaiting_payment' => OrderAwaitsPayment::check($this->resource),
        ];
    }
}
