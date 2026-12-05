# Catalog - Admin Screens

All list screens: highlighted header, server-side pagination, sortable columns,
CSV / XLSX / XLS import and export.

## Categories

Tree view with drag ordering. Fields: name, slug, parent, image, description,
`show_in_menu`, active, SEO. Deleting a category that still has products is blocked.

## Colours

Simple list: name, hex swatch, order, active.

## Products list

Columns: image, name, SKU, category, default variant price, variants count, featured,
active, order.
Filters: category, colour, active, featured, price range.
Bulk: activate, deactivate, feature, delete.

## Product form

Tabs mirroring the storefront detail page:

1. **Basics** - name, slug, SKU, category, colours, featured, active
2. **Variants** - repeater: name, SKU, `price_paise`, `mrp_paise`, default, active, order.
   At least one variant required; exactly one default
3. **Gallery** - multi-upload with drag ordering and alt text
4. **Details** - contains-list repeater, description, care instructions
5. **Related** - manual product picker
6. **SEO** - meta title, meta description

Money inputs accept rupees and store paise. The conversion happens once, in the form
request - never store what the user typed.

## Reviews moderation

Queue of `pending` reviews: product, customer, rating, body, verified badge, submitted at.
Actions: approve, reject. Approval recalculates the product rating aggregates.
Filters: status, rating, product, verified.

## Import / export

Products and variants import from CSV / XLSX / XLS with per-row validation and an error
report. A failed batch writes nothing.

## As built - reviews list (05-12-2026)

`ReviewsTable` (Livewire, `ReviewAdminRepository`) opens on pending reviews, oldest first.
The state filter shows published and turned-down reviews too, so a published review can
still be turned down. Export only - an imported review is a fake one.
