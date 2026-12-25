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
| `delivery_staff_id` | who has the order now, FK to `delivery_staff`, nullable (`2026_12_25_110100`) |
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
| `changed_by` | id, nullable - null for system transitions |
| `changed_by_type` | `customer`, `admin` or `system`: which table `changed_by` belongs to |
| `created_at` | IST wall clock (see conventions) |

This table **is** the customer tracking timeline. Every transition writes a row.

## `order_notes`

Internal staff notes (migration `2026_12_25_100000_create_order_notes_table`). Never sent to the customer.

| Column | Notes |
|---|---|
| `order_id` | FK, cascade |
| `admin_user_id` | the author, FK to `admin_users`, null if that account is deleted |
| `body` | varchar(1000) |
| `created_at` | IST wall clock; no `updated_at`, a note is not edited |

## `delivery_assignments`

Each change of delivery person (`2026_12_25_110200`). Staff only, so not in `order_status_history`,
whose notes the customer reads.

| Column | Notes |
|---|---|
| `order_id` | FK, cascade |
| `from_staff_id` | null: nobody had it |
| `to_staff_id` | null: taken back (rescheduled, or the person can no longer take it) |
| `assigned_by` | `admin_users`, null if that account is deleted |
| `created_at` | |

## `delivery_attempts`

One row per attempt (`2026_12_25_110300`), never changed. Staff only. Orders delivered before this
table have none; the order page then says no proof was recorded.

| Column | Notes |
|---|---|
| `order_id` | FK, cascade |
| `delivery_staff_id`, `delivery_date`, `delivery_slot_id` | as they were for this attempt |
| `outcome` | `delivered` or `failed` |
| `failure_reason` | `recipient_unavailable`, `address_issue`, `reschedule_requested`, `other` |
| `received_by` | proof: who took it |
| `remarks` | varchar(500), nullable |
| `attempted_at` | proof: when it was handed over; for a failure, when it was recorded |
| `recorded_by` | `admin_users`, nullable |

## Models

`Order`, `OrderItem`, `OrderStatusHistory`, `OrderNote`, `DeliveryAssignment`, `DeliveryAttempt`. Casts and relationships only - all money
columns use the money cast, `delivery_date` casts to a date.

## Status enums (separated 13-12-2026)

Order status (fulfilment only): `awaiting_confirmation`, `confirmed`, `processing`, `quality_check`,
`packed`, `delivery_assigned`, `dispatched`, `delivery_failed`, `delivered`, `completed`, `rejected`,
`cancelled`, `expired`.

Payment status (money only): `pending`, `paid`, `failed`, `refund_pending`,
`partially_refunded`, `refunded`. Refunded / partially refunded only once a refund is
processed.

`expired_at` (nullable timestamp) records when an unpaid order ran out its payment window
(`orders.payment_window_minutes`, default 15).

Retired order statuses - `pending_payment`, `paid`, `preparing`, `out_for_delivery`, `payment_failed`,
`refunded` - remain in `order_status_history` (never rewritten), which is why that table's
status columns are read as plain strings. Existing `orders` rows are mapped by
`php artisan florex:orders:separate-statuses` (run `--dry-run` first).
