<?php

declare(strict_types=1);

namespace Florex\Cart\Repositories;

use App\Support\Money;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Support\Carbon;

/**
 * Cart contents are never cached - they are per customer and change constantly.
 */
class CartRepository
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function findForUser(int $userId): ?Cart
    {
        return Cart::query()
            ->with(['items.variant.product', 'coupon'])
            ->where('user_id', $userId)
            ->latest('id')
            ->first();
    }

    public function findForSession(string $sessionToken): ?Cart
    {
        return Cart::query()
            ->with(['items.variant.product', 'coupon'])
            ->whereNull('user_id')
            ->where('session_token', $sessionToken)
            ->latest('id')
            ->first();
    }

    /**
     * Units in the visitor's current cart, for the header badge. One
     * aggregate query, nothing eager-loaded, and nothing created when there
     * is no cart - the badge renders on every page, bots included.
     */
    public function countItems(?int $userId, ?string $sessionToken): int
    {
        $cartId = Cart::query()
            ->when(
                $userId !== null,
                fn ($query) => $query->where('user_id', $userId),
                fn ($query) => $query->whereNull('user_id')->where('session_token', $sessionToken),
            )
            ->latest('id')
            ->value('id');

        if ($cartId === null) {
            return 0;
        }

        return (int) CartItem::query()->where('cart_id', $cartId)->sum('quantity');
    }

    public function create(?int $userId, ?string $sessionToken): Cart
    {
        return Cart::query()->create([
            'user_id' => $userId,
            'session_token' => $sessionToken,
            'expires_at' => Carbon::now()->addDays($this->settings->integer('cart.expiry_days', 30)),
        ]);
    }

    public function findItem(Cart $cart, int $variantId): ?CartItem
    {
        return $cart->items()->where('product_variant_id', $variantId)->first();
    }

    public function addItem(Cart $cart, int $variantId, int $quantity, Money $unitPrice): CartItem
    {
        return $cart->items()->create([
            'product_variant_id' => $variantId,
            'quantity' => $quantity,
            'unit_price_paise' => $unitPrice->paise,
        ]);
    }

    public function setItemQuantity(CartItem $item, int $quantity): void
    {
        $item->update(['quantity' => $quantity]);
    }

    public function setItemPrice(CartItem $item, Money $unitPrice): void
    {
        $item->update(['unit_price_paise' => $unitPrice->paise]);
    }

    public function removeItem(CartItem $item): void
    {
        $item->delete();
    }

    public function clearItems(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    public function setCoupon(Cart $cart, ?int $couponId): void
    {
        $cart->update(['coupon_id' => $couponId]);
    }

    public function attachToUser(Cart $cart, int $userId): void
    {
        $cart->update(['user_id' => $userId, 'session_token' => null]);
    }

    public function delete(Cart $cart): void
    {
        $cart->delete();
    }

    /** The items go with their cart (foreign key). */
    public function deleteAllForUser(int $userId): void
    {
        Cart::query()->where('user_id', $userId)->delete();
    }
}
