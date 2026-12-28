# Database Schema

All tables grouped by module. MySQL, database `florex`.

**Money columns are always `*_paise` integers.** Datetimes are written and read as the IST wall clock - see [conventions](../00-overview/conventions.md#time).

---

## Customers

| Table | Key columns |
|---|---|
| `users` | `email` (unique, required), `name`, `phone` (nullable, unique where given), `is_active`, `last_login_at` |
| `email_otps` | `email` (indexed), `code_hash`, `expires_at`, `attempts`, `consumed_at`, `ip` |
| `addresses` | `user_id`, `label`, `recipient_name`, `recipient_phone`, `full_address`, `area`, `city`, `landmark` (nullable), `district` (nullable), `state`, `pincode`, `is_default`; legacy `house_number`, `street` |
| `device_tokens` | `user_id`, `token`, `platform`, `app_version`, `last_seen_at` |

**No password column.** The email address is the identity and a code emailed to it is the
only proof of ownership. See [D4](../00-overview/decisions.md) and
[authentication.md](../03-api/authentication.md).

## Catalog

| Table | Key columns |
|---|---|
| `categories` | `name` (unique), `slug`, `image`, `description`, `sort_order`, `show_in_menu`, `is_active`, SEO fields, `seo_text` |
| `colours` | `name`, `slug`, `hex`, `sort_order`, `is_active` |
| `products` | `category_id`, `name`, `slug`, `sku`, `description`, `care_instructions`, `contains` (json), `is_featured`, `is_active`, `rating_avg`, `rating_count`, `sort_order`, SEO fields |
| `product_images` | `product_id`, `path`, `alt`, `sort_order` |
| `product_variants` | `product_id`, `name`, `sku`, **`price_paise`**, **`mrp_paise`**, `stock`, `is_default`, `is_active`, `sort_order` |
| `stock_movements` | `product_variant_id`, `sku`, `type`, `stock_change`, `reserved_change`, `stock_after`, `reserved_after`, `reason`, `remarks`, `order_number`, `admin_user_id`, `created_at` - append-only |
| `product_colour` | pivot `product_id`, `colour_id` |
| `related_products` | pivot `product_id`, `related_product_id`, `sort_order` |
| `reviews` | `product_id`, `user_id`, `order_id` (nullable), `rating`, `body`, `is_verified`, `status`, `approved_at`, `approved_by` |
| `product_questions` | `product_id`, `user_id`, `body`, `answer` (nullable), `answered_by`, `answered_at`, `status`, `approved_at`, `approved_by` |
| `content_reports` | `target`, `review_id` or `question_id`, `user_id`, `reason`, `note`, `reported_text`, `status`, `handled_by`, `handled_at`; unique per customer and item |

**Price lives on the variant**, never on the product. Discount percent is derived from
`mrp_paise` and `price_paise`, never stored.

Only `Catalog\Actions\MoveStockAction` writes `stock` and `reserved_stock`, with a `stock_movements` row each time
([D27](../00-overview/decisions.md)).

**`product_variants.stock` is indicative, not a gate.** Rule 5 means a paid order is not
a sale until a human accepts it, so no query refuses an order on this column. It is
admin-maintained, comes down on order **confirmation** only, is floored at zero, and
raises the low-stock alert on the change that takes it under
`catalog.low_stock_threshold`. See `02-modules/catalog/schema.md`.

`reviews.status` and `product_questions.status` are `pending` / `approved` / `rejected` - moderated in admin.

## Delivery

| Table | Key columns |
|---|---|
| `service_pincodes` | `pincode` (unique), `area_name`, `delivery_charge_paise`, `is_active` |
| `delivery_slots` | `label`, `start_time`, `end_time`, `capacity`, `sort_order`, `is_active` |
| `delivery_blackout_dates` | `date` (unique), `reason` |
| `delivery_slot_closures` | `date`, `delivery_slot_id`, unique on (`date`, `delivery_slot_id`) - one slot closed on one date |
| `slot_bookings` | `date`, `delivery_slot_id`, `booked_count`, unique on (`date`, `delivery_slot_id`) |
| `delivery_staff` | `employee_code` (unique), `name`, `phone`, `vehicle_details`, `assigned_area`, `is_available`, `is_active` |

`slot_bookings` is the **capacity counter**. It is locked (`lockForUpdate`) inside the
order transaction so two simultaneous checkouts cannot both take the last place.
Deriving capacity by counting orders is not acceptable - it races.

## Cart

| Table | Key columns |
|---|---|
| `carts` | `user_id` (nullable), `session_token`, `coupon_id` (nullable), `expires_at` |
| `cart_items` | `cart_id`, `product_variant_id`, `quantity`, `unit_price_paise` (snapshot) |

`unit_price_paise` is snapshotted so a mid-session price change does not silently alter
what the customer saw. Prices are re-validated at placement.

## Orders

| Table | Key columns |
|---|---|
| `orders` | `order_number` (`FX…`, unique), `user_id`, `status`, `payment_status`, `subtotal_paise`, `discount_paise`, `delivery_charge_paise`, `tax_paise`, `total_paise`, `coupon_id`, `delivery_date`, `delivery_slot_id`, `delivery_staff_id` (nullable), address snapshot columns, `special_instructions`, `placed_at`, `confirmed_at`, `rejected_at`, `rejection_reason`, `cancelled_at`, `delivered_at` |
| `order_items` | `order_id`, `product_variant_id`, `product_name`, `variant_name`, `sku`, `quantity`, `unit_price_paise`, `line_total_paise` |
| `order_status_history` | `order_id`, `from_status`, `to_status`, `note`, `changed_by`, `changed_by_type`, `created_at` |
| `order_notes` | `order_id`, `admin_user_id`, `body`, `created_at` - staff only |
| `delivery_assignments` | `order_id`, `from_staff_id`, `to_staff_id`, `assigned_by`, `created_at` - staff only |
| `delivery_attempts` | `order_id`, `delivery_staff_id`, `delivery_date`, `delivery_slot_id`, `outcome`, `failure_reason`, `received_by`, `remarks`, `attempted_at`, `recorded_by`, `created_at` - staff only |

Address and product details are **snapshotted onto the order**, so later edits to an
address or product never rewrite order history.

`order_status_history` drives the customer-facing tracking page.

## Payments

| Table | Key columns |
|---|---|
| `payments` | `order_id`, `razorpay_order_id`, `razorpay_payment_id`, `razorpay_signature`, `amount_paise`, `status`, `method`, `raw_payload` (json), `verified_at` |
| `refunds` | `payment_id`, `razorpay_refund_id`, `amount_paise`, `status`, `reason`, `processed_by` (who asked), `processed_at` |

`raw_payload` retains the gateway response for reconciliation and dispute handling.

## Offers

| Table | Key columns |
|---|---|
| `coupons` | `code` (unique), `type` (percent/fixed), `value`, `min_order_paise`, `applies_to`, `scope_config` (json), `customer_type`, `combines_with_offers`, `usage_limit`, `per_user_limit`, `starts_at`, `ends_at`, `is_active`, `is_draft` |
| `coupon_redemptions` | `coupon_id`, `user_id`, `order_id`, `discount_paise` |
| `offers` | `title`, `slug`, `banner`, `description`, `selection_type`, `selection_config` (json), `starts_at`, `ends_at`, `is_active` |

## Content

| Table | Key columns |
|---|---|
| `settings` | `key` (unique), `value`, `group`, `type` - cached |
| `pages` | `slug` (unique), `title`, `body`, `is_published`, SEO fields |
| `faqs` | `category`, `question`, `answer`, `sort_order`, `is_active` |
| `banners` | `title`, `subtitle`, `image`, `cta_text`, `cta_link`, `sort_order`, `starts_at`, `ends_at`, `is_active` |
| `home_sections` | `type`, `title`, `config` (json), `sort_order`, `is_active` |
| `menus` | `location` (header/footer), `name` |
| `menu_items` | `menu_id`, `parent_id`, `label`, `url`, `sort_order`, `is_active` |
| `media` | `path`, `disk`, `mime`, `size`, `alt`, `uploaded_by` |
| `contact_submissions` | `name`, `contact`, `topic`, `order_number`, `message`, `status`, `handled_by` |

`home_sections.type` is one of a fixed set - hero slider, category grid, product carousel,
CTA strip, testimonials. See [D7](../00-overview/decisions.md).

## Notifications

| Table | Key columns |
|---|---|
| `notification_templates` | `event`, `channel`, `subject`, `body`, `is_active`, unique on (`event`, `channel`) |
| `notifications` | Laravel database-channel table, powers the in-app notification centre |
| `notification_preferences` | `user_id` (unique), `promotional_push`, `promotional_email`; both off until the customer says yes |
| `campaigns` | `title`, `message`, `channels`, `status`, `sent_by`, `started_at`; its messages are `notification_logs.campaign_id` |

## Admin

| Table | Key columns |
|---|---|
| `admin_users` | `name`, `email` (unique), `password` (hash), `role` (an `AdminRole` value), `is_active`, `last_login_at`, `remember_token` |
| `audit_logs` | `admin_user_id` (nullable: a server command), `type`, `record_id`, `record`, `field`, `old_value`, `new_value`, `created_at` |

`audit_logs` is append-only and its values are display text. See [D25](../00-overview/decisions.md).

---

## Laravel defaults kept

`cache`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`
(unused but harmless), `personal_access_tokens` (Sanctum).

## Users table rework

The default Laravel migration assumes `email` unique plus `password` required. It is
rewritten **before** anything depends on it, and then revised once (D4): `password` is
dropped entirely, `email` is the unique required identifier, `phone` is nullable and is a
delivery contact, and `firebase_uid` is gone - Firebase no longer authenticates anyone.
