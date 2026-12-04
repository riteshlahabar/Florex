<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use App\Support\Dates;
use Florex\Orders\Models\Order;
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
            'status' => $this->status->value,
            'status_label' => setting('orders.status_label.'.$this->status->value, $this->status->value),
            'payment_status' => $this->payment_status->value,
            'total' => $this->total_paise->toArray(),
            'item_count' => (int) ($this->items_count ?? $this->items->sum('quantity')),
            // Human and machine, both in IST, so the client neither parses a
            // localised string nor shifts a timezone.
            'delivery_date' => Dates::date($this->delivery_date),
            'delivery_date_iso' => $this->delivery_date?->format('Y-m-d'),
            'placed_on' => Dates::dateTime($this->placed_at),
            'placed_on_iso' => $this->placed_at?->toAtomString(),
        ];
    }
}
