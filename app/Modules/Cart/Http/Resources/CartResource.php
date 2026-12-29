<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Resources;

use Florex\Cart\Data\CartTotals;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The cart as both clients render it.
 *
 * Totals are a **preview**. The delivery charge depends on the PIN code, so it
 * is only included when the caller passed one; Orders recalculates everything
 * authoritatively at placement and nothing here is trusted later.
 *
 * @property-read array{cart: Cart, totals: CartTotals} $resource
 */
final class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cart = $this->resource['cart'];
        $totals = $this->resource['totals'];

        return [
            'id' => $cart->id,
            'items' => CartItemResource::collection($cart->items)->resolve($request),
            'coupon' => $cart->coupon === null ? null : [
                'code' => $cart->coupon->code,
                'description' => $cart->coupon->description,
            ],
            'totals' => $totals->toArray(),
            // One flag the client can trust rather than re-deriving it by
            // scanning the lines.
            'has_unavailable_items' => $cart->items->contains(
                fn (CartItem $item): bool => ! $item->isAvailable(),
            ),
        ];
    }
}
