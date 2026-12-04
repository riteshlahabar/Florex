<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use App\Support\Dates;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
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
            'status' => $this->status->value,
            'status_label' => setting('orders.status_label.'.$this->status->value, $this->status->value),
            'payment_status' => $this->payment_status->value,
            'is_awaiting_confirmation' => $this->status === OrderStatus::AwaitingConfirmation,
            'is_cancellable' => in_array($this->status, OrderStatus::cancellableStatuses(), true),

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
