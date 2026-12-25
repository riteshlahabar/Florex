<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use App\Support\Dates;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Orders\Support\OrderPaymentLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order as it appears in a list.
 *
 * `status` is the stable machine value the client switches on; `status_label` is
 * the admin-editable wording for display. Both are sent, so the client never
 * has to hardcode a phrase an admin can change.
 *
 * @mixin Order
 */
final class OrderSummaryResource extends JsonResource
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
            // Added: the payment in words, and how the order is paid.
            'payment_status_label' => OrderPaymentLabel::for($this->resource),
            'payment_method' => $this->payment_method->value,
            'payment_method_label' => $this->payment_method->label(),
            'total' => $this->total_paise->toArray(),
            'item_count' => (int) ($this->items_count ?? $this->items->sum('quantity')),
            // Human and machine, both in IST, so the client neither parses a
            // localised string nor shifts a timezone.
            'delivery_date' => Dates::date($this->delivery_date),
            'delivery_date_iso' => $this->delivery_date?->format('Y-m-d'),
            'placed_on' => Dates::dateTime($this->placed_at),
            'placed_on_iso' => $this->placed_at?->toAtomString(),

            // Added for the app's "My order" card, so it needs no per-order
            // tracking call. All eager-loaded by CustomerOrderListRepository.
            'is_active' => $this->status->isActive(),
            'delivery_slot_label' => $this->whenLoaded('slot', fn () => $this->slot?->label),
            'items' => OrderItemResource::collection($this->whenLoaded('items'))->resolve($request),
            'timeline' => $this->whenLoaded(
                'statusHistory',
                fn () => OrderTimelineEntryResource::collection($this->statusHistory->values())->resolve($request),
            ),
            'latest_update' => $this->whenLoaded('statusHistory', fn () => $this->latestUpdate($request)),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function latestUpdate(Request $request): ?array
    {
        $latest = $this->statusHistory->last();

        return $latest === null ? null : (new OrderTimelineEntryResource($latest))->resolve($request);
    }
}
