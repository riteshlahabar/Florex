# Cart - Schema

## `carts`

| Column | Notes |
|---|---|
| `user_id` | FK, **nullable** - guests have a cart too |
| `session_token` | string, indexed - identifies a guest cart |
| `coupon_id` | FK, nullable - the chosen coupon, revalidated at placement |
| `expires_at` | abandoned carts are pruned on a schedule |

A user has at most one active cart. A guest cart is matched by `session_token` and merged
on sign-in.

## `cart_items`

| Column | Notes |
|---|---|
| `cart_id` | FK, cascade |
| `product_variant_id` | FK - **the variant, never the product** |
| `quantity` | integer, minimum 1 |
| `unit_price_paise` | integer - snapshot at add time |

Unique on (`cart_id`, `product_variant_id`) - adding the same variant again increments
quantity rather than creating a second row.

## `wishlists`

| Column | Notes |
|---|---|
| `user_id` | FK |
| `product_id` | FK - the product, not a variant |

Unique on (`user_id`, `product_id`). Wishlist lives here rather than in Catalog because it
is customer basket behaviour, not catalogue data.

## Models

`Cart`, `CartItem`, `Wishlist`. Casts and relationships only. `unit_price_paise` uses the
money cast.
