# Cart Module

Namespace `Florex\Cart`.

Holds the pre-order basket for both guests and signed-in customers.

## Responsibility

- Cart per user, or per session token for guests
- Cart items referencing a **variant** (never a bare product)
- Unit price snapshots
- Applying and removing a coupon
- Merging a guest cart into the user cart on sign-in

## Not its responsibility

- Coupon rules and validity (`Offers` module - Cart only stores the chosen coupon)
- Serviceability and slots (`Delivery` module)
- Final pricing authority (`Orders` re-prices at placement)

## Key rule

A cart item stores `unit_price_paise` at the moment it was added, so a mid-session price
change can be noticed (the API's `price_changed`). Cart and checkout lines show today's price, as
the totals do (`CartItem::currentPrice()`, 29-12-2026). **The snapshot is not authoritative
for billing** - `PlaceOrderAction` re-prices from current variant prices and tells the
customer if anything changed.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
