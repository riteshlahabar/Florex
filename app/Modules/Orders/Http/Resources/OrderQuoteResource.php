<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use Florex\Orders\Data\OrderQuote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A dry run of the order: what it would cost and whether it could be placed.
 *
 * The DTO is already API-shaped, so this adds one thing - `expected_total_paise`,
 * which the client must send back on POST /orders. That is what lets placement
 * refuse a total that moved in between with PRICE_CHANGED (409) rather than
 * charging a figure the customer never agreed to.
 *
 * @property-read OrderQuote $resource
 */
final class OrderQuoteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->toArray(),
            // Echo it back explicitly rather than making the client dig the
            // figure out of `total.paise` and hope it picked the right one.
            'expected_total_paise' => $this->resource->total->paise,
        ];
    }
}
