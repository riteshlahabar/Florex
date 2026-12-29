<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Repositories\CartRepository;
use Florex\Cart\Repositories\WishlistRepository;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Catalog\Support\QuantityRule;
use Florex\Customers\Exceptions\ApprovalRequiredException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Moves one saved product from the customer's wishlist to their cart. If it
 * cannot be added, it stays in the wishlist.
 */
class MoveWishlistItemToCartAction
{
    public function __construct(
        private readonly WishlistRepository $wishlists,
        private readonly CartRepository $carts,
        private readonly FindWishlistVariantAction $findVariant,
        private readonly AddToCartAction $addToCart,
    ) {}

    /**
     * @throws ModelNotFoundException when it is not in this customer's wishlist
     * @throws ApprovalRequiredException
     * @throws OutOfStockException
     */
    public function handle(Cart $cart, int $userId, int $productId): CartItem
    {
        $saved = $this->wishlists->findOrFail($userId, $productId);
        $variant = $this->findVariant->handle($saved->product)
            ?? throw OutOfStockException::for((string) $saved->product?->name, 0);

        return DB::transaction(function () use ($cart, $userId, $productId, $variant): CartItem {
            // The smallest quantity it sells in, or one step more when it is already in the cart.
            $inCart = (int) $this->carts->findItem($cart, $variant->id)?->quantity;
            $line = $this->addToCart->handle($cart, $variant->id, QuantityRule::of($variant)->nextAfter($inCart));
            $this->wishlists->remove($userId, $productId);

            return $line;
        });
    }
}
