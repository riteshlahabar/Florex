<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Repositories\CartRepository;
use Florex\Catalog\Support\QuantityRule;
use Illuminate\Support\Facades\DB;

/**
 * On sign-in the guest cart is folded into the customer cart: quantities summed,
 * prices re-snapshotted from the variant, guest cart deleted. One transaction,
 * so a failure halfway cannot leave the customer with two carts.
 */
class MergeGuestCartAction
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(string $sessionToken, int $userId): ?Cart
    {
        $guestCart = $this->carts->findForSession($sessionToken);

        if ($guestCart === null) {
            return $this->carts->findForUser($userId);
        }

        return DB::transaction(function () use ($guestCart, $userId): Cart {
            $userCart = $this->carts->findForUser($userId);

            if ($userCart === null) {
                $this->carts->attachToUser($guestCart, $userId);

                return $guestCart->refresh();
            }

            foreach ($guestCart->items as $item) {
                $this->mergeItem($userCart, $item);
            }

            if ($userCart->coupon_id === null && $guestCart->coupon_id !== null) {
                $this->carts->setCoupon($userCart, $guestCart->coupon_id);
            }

            $this->carts->delete($guestCart);

            return $userCart->refresh();
        });
    }

    private function mergeItem(Cart $userCart, CartItem $guestItem): void
    {
        $existing = $this->carts->findItem($userCart, $guestItem->product_variant_id);

        if ($existing instanceof CartItem) {
            // Two allowed quantities can add up to one between steps: up to the next.
            $this->carts->setItemQuantity(
                $existing,
                QuantityRule::of($guestItem->variant)->roundUp($existing->quantity + $guestItem->quantity),
            );
            $this->carts->setItemPrice($existing, $guestItem->variant?->price_paise ?? $existing->unit_price_paise);

            return;
        }

        $this->carts->addItem(
            $userCart,
            $guestItem->product_variant_id,
            $guestItem->quantity,
            $guestItem->variant?->price_paise ?? $guestItem->unit_price_paise,
        );
    }
}
