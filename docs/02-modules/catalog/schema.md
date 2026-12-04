# Catalog - Schema

## `categories`

`parent_id` (nullable, self), `name`, `slug` (unique), `image`, `description`,
`sort_order`, `show_in_menu`, `is_active`, `meta_title`, `meta_description`.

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

## `product_variants`

| Column | Notes |
|---|---|
| `product_id` | FK |
| `name` | Classic, With Chocolates, With Cake |
| `sku` | unique |
| **`price_paise`** | integer - the selling price |
| **`mrp_paise`** | integer - strike-through price |
| `is_default` | exactly one per product |
| `is_active`, `sort_order` | |

Prototype values: Classic `79500`, With Chocolates `109500`, With Cake `114500`.

## `product_images`

`product_id`, `path`, `alt`, `sort_order`. Drives the detail page gallery with thumbnail
selection.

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

## Models

`Category`, `Colour`, `Product`, `ProductVariant`, `ProductImage`, `Review`.
Relationships and casts only. `price_paise` uses the money cast.
