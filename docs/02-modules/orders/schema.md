# Orders - Schema

## `orders`

| Column | Notes |
|---|---|
| `order_number` | `FX…`, **unique** |
| `user_id` | FK |
| `status` | see the state machine |
| `payment_status` | `pending`, `paid`, `failed`, `refunded` |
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
| `pincode`, `area`, `landmark`, `full_address` | snapshot |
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
| `quantity` | integer |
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

## Status enum

`pending_payment`, `paid`, `awaiting_confirmation`, `confirmed`, `preparing`,
`out_for_delivery`, `delivered`, `payment_failed`, `rejected`, `cancelled`, `refunded`.
