<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use App\Support\Dates;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\CustomerCancellationRule;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Orders\Support\OrderPaymentLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A placed order in full.
 *
 * The recipient block is the snapshot taken at placement, not a live read of
 * the saved address - editing or deleting that address later must not rewrite
 * order history.
 *
 * Business rule 5 is visible here: `status` reaching `awaiting_confirmation`
 * means paid and received, **not** a confirmed sale. `is_awaiting_confirmation`
 * is sent so a client can say so plainly rather than inferring it from a
 * status string it has to keep in step with the backend.
 *
 * @mixin Order
 */
final class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'status' => $this->status->apiValue(),
            // Unpaid online orders read "awaiting payment" (OrderAwaitsPayment).
            'status_label' => OrderAwaitsPayment::label($this->resource),
            'payment_status' => $this->payment_status->value,
            // Added: the payment in words, for the customer.
            'payment_status_label' => OrderPaymentLabel::for($this->resource),
            // Waiting for FLOREX. An unpaid online order is waiting for its
            // payment instead, which `is_awaiting_payment` (added) says.
            'is_awaiting_confirmation' => $this->status === OrderStatus::AwaitingConfirmation
                && ! OrderAwaitsPayment::check($this->resource),
            'is_awaiting_payment' => OrderAwaitsPayment::check($this->resource),
            // The same rule CancelOrderAction enforces: status, unpaid online, cutoff.
            'is_cancellable' => app(CustomerCancellationRule::class)->allows($this->resource),
            // Added: payment method, and the ask-to-cancel flow once work has started.
            'payment_method' => $this->payment_method->value,
            'payment_method_label' => $this->payment_method->label(),
            'can_request_cancellation' => $this->cancellation_requested_at === null
                && in_array($this->status, OrderStatus::cancellationRequestStatuses(), true),
            // Shown when neither cancelling nor asking is possible: the cutoff, in words.
            'cancellation_closed_reason' => $this->cancellation_requested_at === null
                && in_array($this->status, OrderStatus::cancellationRequestStatuses(), true)
                ? null
                : app(CustomerCancellationRule::class)->cutoffReason($this->resource),
            'cancellation_requested_on' => Dates::dateTime($this->cancellation_requested_at),

            'items' => OrderItemResource::collection($this->whenLoaded('items'))->resolve($request),

            'totals' => [
                'subtotal' => $this->subtotal_paise->toArray(),
                'discount' => $this->discount_paise->toArray(),
                'delivery_charge' => $this->delivery_charge_paise->toArray(),
                'tax' => $this->tax_paise->toArray(),
                'total' => $this->total_paise->toArray(),
            ],

            'coupon' => $this->whenLoaded('coupon', fn () => $this->coupon === null ? null : [
                'code' => $this->coupon->code,
            ]),

            'delivery' => [
                'date' => Dates::date($this->delivery_date),
                'date_iso' => $this->delivery_date?->format('Y-m-d'),
                'slot' => $this->whenLoaded('slot', fn () => $this->slot?->label),
            ],

            'recipient' => [
                'name' => $this->recipient_name,
                'phone' => $this->recipient_phone,
                'pincode' => $this->pincode,
                'area' => $this->area,
                'landmark' => $this->landmark,
                'full_address' => $this->full_address,
                'city' => $this->city,
                // Null on orders placed before the standard address format.
                'district' => $this->district,
                'state' => $this->state,
                // Legacy: `full_address` is the Address field now.
                'house_number' => $this->house_number,
                'street' => $this->street,
            ],

            'special_instructions' => $this->special_instructions,

            // The reason a rejected order was refused is the customer's to see:
            // rule 5 means FLOREX can decline, and "we could not accept this"
            // without a reason is worse than no message at all.
            'rejection_reason' => $this->rejection_reason,

            'placed_on' => Dates::dateTime($this->placed_at),
            'placed_on_iso' => $this->placed_at?->toAtomString(),
            'confirmed_on' => Dates::dateTime($this->confirmed_at),
            'delivered_on' => Dates::dateTime($this->delivered_at),
            'cancelled_on' => Dates::dateTime($this->cancelled_at),
        ];
    }
}
