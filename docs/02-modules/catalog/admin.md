# Catalog - Admin Screens

All list screens: highlighted header, server-side pagination, sortable columns,
CSV / XLSX / XLS import and export.

## Categories

Top-level categories only, in shop order. Form: name, sort order, image upload (required when adding) and a "Live in the shop" toggle.
Description, SEO and `show_in_menu` are not on this form and keep what they hold; a parent is refused here.
Each row has an Active/Inactive toggle, edit and delete icons. Delete is blocked, with the
reason, while products, sub-categories, offers or homepage sections use the category.

**Slugs are backend-only** on every admin screen (`DerivesSlug`): a new record gets one from
its name, a rename keeps the old one so links never break, and a clash is an error on the
name. Export files still carry the slug.

**Names are unique** (`UniqueName`), ignoring case: colours, products, main categories
against every category, and sub-categories within one parent (`CategoryNames`): Roses and Lilies
may each have a "Red". A main category shares its name with nothing, because a sheet that says
only "Red" would put the product in the main one. Where two share a name, pickers and the shop
lists show "Roses / Red". A name freed by a rename can be reused
and gets the next slug (`red-2`). A sheet row without a slug matches on the name (`NamedRows`),
and a category row on the name and parent.
Product sheets match on SKU and may repeat a name.

**Several forms on one page:** give each a `FormState`, so one form's old input and errors never
fill another.

## Sub-categories

A sub-category is a `categories` row with a `parent_id`; there is no second table. The
sidebar item sits below Categories and needs the same ability (`catalog.manage`).

- List: name, parent, products, order, active. Parent and status filters, search, sorting,
  import and export (same columns as Categories; Parent is required on every row).
- Form: parent, name, sort order, image, "Live in the shop".
- Parents offered are the top-level categories. Older data nested deeper keeps its own parent
  on the list, so an edit does not move it.
- Each screen finds only its own level: an id from the other one is a 404
  (`Route::bind` in `CatalogServiceProvider`).
- Both imports refuse to place a category that has sub-categories under another, and refuse a
  blank parent for an existing sub-category.

**Parents that already have products.** A product in a category with sub-categories must use
one of them. Adding the first sub-category moves nothing: the parent's products stay in the
shop, but their edit form will not save until a sub-category is chosen. The Sub-categories
screen shows how many products each such parent holds, with a link to them.

## Colours

List: swatch, name, order, Active/Inactive toggle, edit and delete icons. Add and edit use a
colour palette; the hex code is stored and exported but not shown. A colour that products
use cannot be deleted (`DeleteColourAction`) - make it inactive instead.

## Products list

The category reads "Category / Sub-category". The category filter includes everything under
the chosen category; "Sub-category: Needs choosing" lists products still directly in a
category that has sub-categories.

The category reads "Category / Sub-category". The category filter includes everything under
the chosen category; "Sub-category: Needs choosing" lists products still directly in a
category that has sub-categories.

The category reads "Category / Sub-category". The category filter includes everything under
the chosen category; "Sub-category: Needs choosing" lists products still directly in a
category that has sub-categories.

The category reads "Category / Sub-category". The category filter includes everything under
the chosen category; "Sub-category: Needs choosing" lists products still directly in a
category that has sub-categories.

Columns: image, name, SKU, category, default variant price, variants count, featured,
active, order.
Filters: category, colour, active, featured, price range.
Per row: Active/Inactive toggle, edit and delete icons, Feature/Unfeature. A product that was
ever ordered or reviewed, or that an offer or homepage section lists, cannot be deleted.

## Product form

Tabs mirroring the storefront detail page:

1. **Basics** - name, SKU, category, colours, featured, active
2. **Variants** - repeater: name, SKU, `price_paise`, `mrp_paise`, `stock`, default,
   active, order. At least one variant required; exactly one default
3. **Gallery** - multi-upload with drag ordering and alt text
4. **Details** - contains-list repeater, description, care instructions
5. **Related** - manual product picker

**Category and Sub-category** are two dropdowns over the single `products.category_id`, which
holds the sub-category when one is chosen and otherwise the category. The second lists only
the chosen category's sub-categories; it is required when there are any and disabled ("No
sub-categories") when there are none. `ProductRequest` refuses a pair that does not match. A
request with only `category_id` and no `subcategory_id` field still works: the id is then the
product's own category.

Money inputs accept rupees and store paise. The conversion happens once, in the form
request - never store what the user typed.

**In stock** is units on hand. With none available the shop shows Out of Stock and Add to
Cart is disabled; stock is reserved at placement and deducted at confirmation. A
variant at or below `catalog.low_stock_threshold` shows a "`n` left" pill beside its
on-sale pill, and the count drops by the quantity sold when an order is confirmed. The
field is only applied when it is submitted, so the on-sale toggle - which posts no stock -
cannot reset a count to zero.

## Reviews moderation

Queue of `pending` reviews: product, customer, rating, body, verified badge, submitted at.
Actions: approve, reject. Approval recalculates the product rating aggregates.
Filters: status, rating, product, verified.

## Import / export

Products and variants import from CSV / XLSX / XLS with per-row validation and an error
report. A failed batch writes nothing.

A product's category is exported as "Roses / Red Roses" and imports the same way
(`ProductCategoryResolver`). Older files with a plain name still work while one category has
that name; if two do, the row is refused and the full names are shown. A product already in
the named category or under it stays where it is.

A product's category is exported as "Roses / Red Roses" and imports the same way
(`ProductCategoryResolver`). Older files with a plain name still work while one category has
that name; if two do, the row is refused and the full names are shown. A product already in
the named category or under it stays where it is.

A product's category is exported as "Roses / Red Roses" and imports the same way
(`ProductCategoryResolver`). Older files with a plain name still work while one category has
that name; if two do, the row is refused and the full names are shown. A product already in
the named category or under it stays where it is.

A product's category is exported as "Roses / Red Roses" and imports the same way
(`ProductCategoryResolver`). Older files with a plain name still work while one category has
that name; if two do, the row is refused and the full names are shown. A product already in
the named category or under it stays where it is.

## As built - reviews list (05-12-2026)

`ReviewsTable` (Livewire, `ReviewAdminRepository`) opens on pending reviews, oldest first.
The state filter shows published and turned-down reviews too, so a published review can
still be turned down. Export only - an imported review is a fake one.
