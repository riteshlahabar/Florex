<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use App\Support\Dates;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Order tracking: the order plus the transitions it has been through.
 *
 * The timeline is the status history table, which is written once per
 * transition and never edited - so this is the record of what happened, not a
 * reconstruction from the current status.
 *
 * Who made a change is deliberately not reported. An admin's name is internal;
 * the customer needs the step and the time, and the note if there is one.
 *
 * @property-read array{order: Order, timeline: Collection<int, OrderStatusHistory>} $resource
 */
final class OrderTrackingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order' => (new OrderResource($this->resource['order']))->resolve($request),
            'timeline' => $this->resource['timeline']
                ->map(fn (OrderStatusHistory $entry): array => [
                    'status' => $entry->to_status->value,
                    'status_label' => setting(
                        'orders.status_label.'.$entry->to_status->value,
                        $entry->to_status->value,
                    ),
                    'note' => $entry->note,
                    'at' => Dates::dateTime($entry->created_at),
                    'at_iso' => $entry->created_at?->toAtomString(),
                ])
                ->values()
                ->all(),
        ];
    }
}
