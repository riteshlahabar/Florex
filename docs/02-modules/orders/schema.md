# Orders - Schema

## `orders`

| Column | Notes |
|---|---|
| `order_number` | `FX…`, **unique** |
| `user_id` | FK |
| `status` | see the state machine |
| `payment_status` | varchar(20): `pending`, `paid`, `failed`, `refund_pending`, `partially_refunded`, `refunded` - independent of `status` |
| `subtotal_paise` | integer |
| `discount_paise` | integer |
| `delivery_charge_paise` | integer |
| `tax_paise` | integer |
| `total_paise` | integer |
| `coupon_id` | FK, nullable |
| `delivery_date` | date, IST calendar date |
| `delivery_slot_id` | FK |
| `recipient_name` | address **snapshot** |
| `recipient_phone` | snapshot |
| `full_address`, `area`, `city`, `landmark`, `district`, `state`, `pincode` | snapshot, in the standard address order. `district` is null on orders placed before 17-12-2026 |
| `house_number`, `street` | legacy snapshot, nullable |
| `special_instructions` | text, nullable |
| `placed_at`, `confirmed_at`, `rejected_at`, `cancelled_at`, `delivered_at` | timestamps, UTC |
| `rejection_reason` | text, nullable |
| `confirmed_by`, `rejected_by` | admin user FK, nullable |

**Address is snapshotted onto the order.** If the customer later edits or deletes that
address, order history must not change.

## `order_items`

| Column | Notes |
|---|---|
| `order_id` | FK, cascade |
| `product_variant_id` | FK - kept for reporting |
| `product_name` | **snapshot** |
| `variant_name` | snapshot |
| `sku` | snapshot |
| `quantity` | integer - counted in `unit` |
| `unit` | **snapshot** of the variant's unit at placement (`VariantUnit` key, default `piece`; old rows became `piece`). Added by the Catalog migration `2026_12_18_200000_add_unit_to_variants_and_order_items`; copied by `RepriceCartAction` -> `PricedLine` |
| `unit_price_paise` | integer - the price actually charged |
| `line_total_paise` | integer |

Product details are snapshotted for the same reason as the address - renaming a product
must not rewrite past invoices.

## `order_status_history`

| Column | Notes |
|---|---|
| `order_id` | FK |
| `from_status`, `to_status` | |
| `note` | nullable - carries the rejection reason |
| `changed_by` | user FK, nullable - null for system transitions |
| `created_at` | IST wall clock (see conventions) |

This table **is** the customer tracking timeline. Every transition writes a row.

## Models

`Order`, `OrderItem`, `OrderStatusHistory`. Casts and relationships only - all money
columns use the money cast, `delivery_date` casts to a date.

## Status enums (separated 13-12-2026)

Order status (fulfilment only): `pending_payment`, `awaiting_confirmation`, `confirmed`,
`processing`, `packed`, `dispatched`, `delivered`, `rejected`, `cancelled`, `expired`.

Payment status (money only): `pending`, `paid`, `failed`, `refund_pending`,
`partially_refunded`, `refunded`. Refunded / partially refunded only once a refund is
processed.

`expired_at` (nullable timestamp) records when an unpaid order ran out its payment window
(`orders.payment_window_minutes`, default 15).

Retired order statuses - `paid`, `preparing`, `out_for_delivery`, `payment_failed`,
`refunded` - remain in `order_status_history` (never rewritten), which is why that table's
status columns are read as plain strings. Existing `orders` rows are mapped by
`php artisan florex:orders:separate-statuses` (run `--dry-run` first).
