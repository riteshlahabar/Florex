<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use App\Support\Dates;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\OrderStatusHistory;
use Florex\Orders\Support\OrderAwaitsPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One step of an order's status history, as the customer sees it. Who made
 * the change is deliberately not reported - an admin's name is internal.
 *
 * Shared by the tracking endpoint and the order list, so both read the same.
 *
 * @mixin OrderStatusHistory
 */
final class OrderTimelineEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // A plain string: older rows hold retired values the enum does not have.
            'status' => OrderStatus::tryFrom($this->to_status)?->apiValue() ?? $this->to_status,
            'status_label' => OrderAwaitsPayment::stepLabel($this->resource),
            'note' => $this->note,
            'at' => Dates::dateTime($this->created_at),
            'at_iso' => $this->created_at?->toAtomString(),
        ];
    }
}
