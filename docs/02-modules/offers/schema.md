# Offers - Schema

## `coupons`

| Column | Notes |
|---|---|
| `code` | string, **unique**, stored uppercase |
| `description` | shown on the storefront |
| `type` | `percent` or `fixed` |
| `value` | integer - percent points, or paise when fixed |
| `min_order_paise` | integer - minimum subtotal to qualify |
| `usage_limit` | integer, nullable - total redemptions allowed |
| `per_user_limit` | integer, nullable - redemptions per customer |
| `starts_at`, `ends_at` | timestamps, nullable |
| `is_active` | boolean |

There is no maximum-discount cap: `max_discount_paise` was dropped by
`2026_12_18_140000_drop_max_discount_from_coupons` (owner, 18-12-2026).

`value` meaning depends on `type`, which is why the column is an integer either way -
percent points for `percent`, paise for `fixed`. No floats anywhere.

## `coupon_redemptions`

| Column | Notes |
|---|---|
| `coupon_id` | FK |
| `user_id` | FK |
| `order_id` | FK, **unique** - one redemption per order |
| `discount_paise` | integer - the discount actually granted |

Written inside the order transaction. The unique `order_id` prevents a double redemption
from a retried placement.

Usage counts are derived from this table, not from a counter column on `coupons` - a
counter would drift when orders are rejected.

## `offers`

| Column | Notes |
|---|---|
| `title`, `slug` | slug unique |
| `banner` | image path |
| `description` | text |
| `selection_type` | `manual`, `category`, `newest`, `featured` |
| `selection_config` | json - product ids or category ids |
| `starts_at`, `ends_at` | timestamps, nullable |
| `sort_order`, `is_active` | |

An offer collection is a curated product grouping for the storefront Offers page. It is
display-only - it grants no discount by itself.

## Models

`Coupon`, `CouponRedemption`, `Offer`. Casts and relationships only.
