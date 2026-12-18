# Cart - API

Prefix `/api/v1`.

Cart routes work **with or without** auth. A guest sends an `X-Cart-Token` header; a
signed-in customer is resolved from the Sanctum token.

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/cart` | Current cart with items and totals |
| `POST` | `/cart/items` | Add a variant |
| `PATCH` | `/cart/items/{id}` | Change quantity - **scoped to the caller cart** |
| `DELETE` | `/cart/items/{id}` | Remove - **scoped to the caller cart** |
| `DELETE` | `/cart` | Clear |
| `POST` | `/cart/coupon` | Apply a coupon code |
| `DELETE` | `/cart/coupon` | Remove the coupon |
| `POST` | `/cart/merge` | **Auth.** Merge a guest cart after sign-in |

## Wishlist

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/wishlist` | **Auth.** List |
| `POST` | `/wishlist` | **Auth.** Add a product |
| `DELETE` | `/wishlist/{productId}` | **Auth.** Remove |

## Totals shape

Every money value is paise plus a display string:

```
subtotal         -> { paise: 159000, display: "INR 1,590" }
discount         -> { paise: 15900,  display: "INR 159" }
delivery_charge  -> { paise: 5000,   display: "INR 50" }
total            -> { paise: 148100, display: "INR 1,481" }
```

`delivery_charge` is zero until a PIN is known.

## Price-change flag

If a snapshot differs from the current variant price, the item carries
`price_changed: true` with both values, so the client can tell the customer rather than
silently rebilling.

## Stock flag

Each item carries `is_in_stock` (`stock - reserved_stock > 0` on its variant, as in the
product API). The count is never sent. See `docs/03-api/conventions.md` for the item shape.

## Security

`/cart/items/{id}` is an IDOR surface. Item lookups always go through a cart-scoped
Repository method, never `CartItem::find($id)`.
