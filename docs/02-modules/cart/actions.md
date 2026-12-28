# Cart - Actions

## `GetCartAction`

Resolves the cart for the current user, or by `session_token` for a guest, creating one if
absent. Returns items with live variant prices alongside the snapshot, so the storefront
can flag a change.

## `AddToCartAction`

- Input: variant id, quantity
- Rejects inactive variants and inactive products
- Upserts: same variant increments quantity
- The new total must fit the variant's minimum and step (`Catalog\Support\QuantityRule`), or
  `QUANTITY_NOT_ALLOWED`; a merged guest cart is rounded up instead
- Snapshots `unit_price_paise` from the current variant price

## `UpdateCartItemAction`

Quantity change, by the variant's minimum and step. **Ownership check** - the item must belong to the caller cart.

## `RemoveCartItemAction`

Ownership check, then delete.

## `ClearCartAction`

Empties the cart. Called after a successful order placement.

## `ApplyCouponAction`

Delegates validity to the `Offers` module, then stores `coupon_id` on the cart.
Re-validated at placement - a coupon can expire between cart and checkout.

## `RemoveCouponAction`

Clears `coupon_id`.

## `MergeGuestCartAction`

On sign-in, merges the guest cart into the user cart: quantities summed, prices
re-snapshotted, guest cart deleted. Runs in one transaction.

## `CalculateCartTotalsAction`

Returns subtotal, discount, delivery charge and total - **all in paise**.

Delivery charge comes from `Delivery` once a PIN is known, and is zero until then. This
Action is a preview only; `Orders` recalculates authoritatively at placement.

## `PruneAbandonedCartsAction`

Scheduled. Deletes carts past `expires_at` with no linked order.

## Wishlist

`AddToWishlistAction`, `RemoveFromWishlistAction`, `ListWishlistAction` - all
user-scoped, all requiring authentication.

`MoveWishlistItemToCartAction` puts one of the option the wishlist quotes in the cart and removes the product
from the wishlist, together. `FindWishlistVariantAction` says which option that is, or null when it cannot
be bought now: the button shows only then, and only to an approved customer. The app can do the same with
`POST /cart/items` and `DELETE /wishlist/{productId}`.

## `CountWishlistItemsAction`

How many products a customer has saved; read by the account overview.
