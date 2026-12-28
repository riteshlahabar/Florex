# Catalog - Schema

## `categories`

`name` (unique), `slug` (unique), `image`, `description`, `sort_order`, `show_in_menu`,
`is_active`, `meta_title`, `meta_description`. One flat level: `parent_id` was dropped by
`2026_12_18_130000_flatten_categories`, which first moved sub-category products (and offer /
homepage-section selections) to the top-level category and deleted the sub-categories. The
unique index on `name` is skipped, with a warning, if two names already clash.

Seeded from the prototype: Roses, Bouquets, Garlands, Lilies, Marigold, Loose Flowers,
Exotic and Seasonal.

## `colours`

`name`, `slug` (unique), `hex`, `sort_order`, `is_active`.
Seeded: Red, Pink, White, Yellow, Mixed. Drives the shop colour filter.

## `products`

| Column | Notes |
|---|---|
| `category_id` | FK |
| `name`, `slug` | slug unique |
| `sku` | `FLO-<TYPE>-<NNN>`, unique |
| `description` | text |
| `care_instructions` | text - the prototype lists three care bullets |
| `contains` | json - the product contains bullet list |
| `is_featured`, `is_active` | |
| `rating_avg`, `rating_count` | denormalised, recalculated on review approval |
| `sort_order` | |
| SEO | `meta_title`, `meta_description` |
| `flower_type`, `variety`, `grade` | texts, nullable |
| `is_seasonal`, `is_popular`, `is_best_selling` | labels (`ProductLabel`), also homepage carousels |
| `available_from`, `available_until` | on sale between these, nullable. Outside them it is a 404 and cannot be bought |
| `archived_at` | nullable. Archived: off the shop and out of the admin list |
| `lead_time_days` | days it needs to prepare, default 0 |
| `delivery_date_rule`, `delivery_dates` | `any`, `only` or `except` the json list of `yyyy-mm-dd` dates |

Added by `2026_12_28_100000_add_details_labels_and_schedule_to_products` and
`2026_12_28_100200_add_booking_rules_to_products`. "On sale" everywhere is `FiltersSellable::whereOnSale()` /
`Product::isOnSale()`: active, not archived, inside its schedule.

## `product_variants`

| Column | Notes |
|---|---|
| `product_id` | FK |
| `name` | Classic, With Chocolates, With Cake |
| `unit` | string(20), default `piece` - what one unit is (`Catalog\Enums\VariantUnit`: `piece`, `bundle`, `kg`, `dozen`, `pack`, `bunch`, `stem`, `box`). **Price and stock both count one of these**: `price_paise` 50000 with unit `bundle` is "₹500 / bundle". Added by `2026_12_18_200000_add_unit_to_variants_and_order_items` (existing rows became `piece`) |
| `sku` | unique |
| **`price_paise`** | integer - the selling price |
| **`mrp_paise`** | integer - strike-through price |
| **`stock`** | unsigned integer, default `0` - units on hand. **Indicative, not a gate** |
| `min_quantity`, `quantity_step` | default 1 - sold from the minimum, in steps (`QuantityRule`, at most 99). Less free stock than the minimum counts as out of stock. `2026_12_28_100100_add_quantity_rules_to_product_variants` |
| `stems_per_pack` | nullable - stems in one unit |
| `is_default` | exactly one per product |
| `is_active`, `sort_order` | |

The single `image` column was replaced by `product_variant_images` (below).

Prototype values: Classic `79500`, With Chocolates `109500`, With Cake `114500`.

### `stock` is not a gate on selling

Rule 5 puts a human between a paid order and a confirmed sale, so nothing in FLOREX
refuses an order because this number is low or zero - the New orders card is where
real availability is decided. What `stock` does:

- an admin maintains it on the product's variants screen;
- it comes down by the quantity sold when an order is **confirmed** (`DeductVariantStockAction`,
  called from `ConfirmOrderAction`) - never on placement, never on rejection;
- floored at zero, because a variant can be sold past what was recorded;
- crossing `catalog.low_stock_threshold` downwards raises `VariantStockLow`, which the
  Notifications module turns into the `admin.stock.low` alert.

Deliberately **not** exposed in the customer API: a count the client cannot rely on
would read as a promise FLOREX has not made.

## `stock_movements` (25-12-2026)

One row per change of a variant's stock, only ever added (D27). Migration
`2026_12_25_130000_create_stock_movements_table`; it also adds an `opening` row for each variant that holds
stock, without changing any count.

| Column | Notes |
|---|---|
| `product_variant_id`, `sku` | no foreign key: the history outlives a deleted variant. `sku` as it was then |
| `type` | `opening`; staff: `received`, `damaged`, `written_off`, `adjusted`; orders: `reserved`, `sold`, `released`, `restocked` |
| `stock_change`, `reserved_change` | signed. A variant's rows add up to what it holds |
| `stock_after`, `reserved_after` | the figures right after |
| `reason`, `remarks` | typed by staff |
| `order_number` | order changes only |
| `admin_user_id` | staff changes only; restricts deleting that admin |
| `created_at` | |

## `product_images`

`product_id`, `path`, `alt`, `sort_order`. Drives the detail page gallery with thumbnail
selection.

## `product_variant_images`

`product_variant_id` (FK, cascade on delete), `path`, `sort_order` (tiny int, lowest first),
timestamps. **At most 5 per variant** (`SyncVariantPhotosAction::MAX`, enforced in the form
request and the Action). Created by `2026_12_18_150000_create_product_variant_images_table`,
which moved each `product_variants.image` in as that variant's first photo and dropped the
column (down() restores the column from the first photo; the others are lost). `path` is
registered in `ImageStore::REFERENCES`, so a shared file is never deleted.

## `product_colour`

Pivot `product_id`, `colour_id` - a product may be multi-colour (the Mixed filter).

## `related_products`

Pivot `product_id`, `related_product_id`, `sort_order` - the manual You may also like
picks. A rule-based fallback uses same-category products.

## `reviews`

`product_id`, `user_id`, `order_id` (nullable), `rating` (1-5), `body`, `is_verified`,
`status` (`pending`/`approved`/`rejected`), `approved_at`, `approved_by`.

`is_verified` is true when `order_id` links a delivered order containing the product -
that is what renders the prototype Verified customer badge.

## `product_questions`

`product_id`, `user_id`, `body`, `answer` (nullable), `answered_by`, `answered_at`, `status`
(`pending`/`approved`/`rejected`), `approved_at`, `approved_by`. One answer per question. A product
with questions cannot be deleted.

## `content_reports`

`target` (`review`/`question`/`answer`), `review_id` or `question_id` (an answer uses its question's
id), `user_id`, `reason` (`spam`/`offensive`/`wrong`/`other`), `note`, `reported_text` (what it said
then), `status` (`open`/`kept`/`removed`), `handled_by`, `handled_at`. Unique on
(`user_id`, `review_id`) and (`user_id`, `question_id`, `target`).

## Models

`Category`, `Colour`, `Product`, `ProductVariant`, `ProductImage`, `ProductVariantImage`, `Review`,
`ProductQuestion`, `ContentReport`.
Relationships and casts only. `price_paise` uses the money cast.
