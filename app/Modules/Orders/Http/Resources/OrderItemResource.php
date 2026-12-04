<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use Florex\Orders\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of a placed order.
 *
 * Every field is the snapshot taken at placement, not a live read through the
 * variant: renaming a product or re-pricing it must not rewrite what the
 * customer was charged.
 *
 * @mixin OrderItem
 */
final class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_name' => $this->product_name,
            'variant_name' => $this->variant_name,
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price_paise->toArray(),
            'line_total' => $this->line_total_paise->toArray(),
        ];
    }
}
