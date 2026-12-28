# Catalog - Admin Screens

All list screens: highlighted header, server-side pagination, sortable columns,
CSV / XLSX / XLS import and export.

## Categories

Every category, in shop order - categories are one flat level (sub-categories were removed
18-12-2026; products are narrowed by colour instead). Form: name, sort order, image upload (required when adding), a "Live in the shop" toggle and,
since 25-12-2026, three optional search-engine fields: page title, page description and the text under
the products (`seo_text`, plain text, first page only). They are also three columns of the sheet; a blank
cell keeps what the category has. Description and `show_in_menu` are not on this form and keep what they hold.
Each row has an Active/Inactive toggle, edit and delete icons. Delete is blocked, with the
reason, while products, offers or homepage sections use the category.

**Slugs are backend-only** on every admin screen (`DerivesSlug`): a new record gets one from
its name, a rename keeps the old one so links never break, and a clash is an error on the
name. Export files still carry the slug.

**Names are unique** (`UniqueName`), ignoring case: colours, products and categories (the
database also has a unique index on `categories.name`, see the flatten migration). A name freed by a rename can be reused
and gets the next slug (`red-2`). A sheet row without a slug matches on the name (`NamedRows`),
and a category row on the name; an older sheet's Parent column is ignored.
Product sheets match on SKU and may repeat a name.

**Several forms on one page:** give each a `FormState`, so one form's old input and errors never
fill another.

## Colours

List: swatch, name, order, Active/Inactive toggle, edit and delete icons. Add and edit use a
colour palette; the hex code is stored and exported but not shown. A colour that products
use cannot be deleted (`DeleteColourAction`) - make it inactive instead.

## Products list

The category column and filter are the plain category name. A product sheet's Category cell
is the name; an older sheet's "Roses / Red" is read as "Roses", where the migration moved
those products.

Columns: image, name, SKU, category, default variant price, variants count, featured,
active, order.
Filters: category, colour, active, featured, price range.
Per row: Active/Inactive toggle, edit and delete icons, Feature/Unfeature. A product that was
ever ordered or reviewed, or that an offer or homepage section lists, cannot be deleted.

## Product form

Tabs mirroring the storefront detail page:

1. **Basics** - name, SKU, category, colours, featured, active
2. **Variants** - repeater: name, SKU, MRP then selling price (both required, in rupees,
   stored as `mrp_paise` / `price_paise`), `stock`, default, active, order. At least one
   variant required; exactly one default. There is **no discount input**: the discount is
   only ever derived from MRP and selling price (`DisplayPrice`, floored), shown as a
   read-only "27% off" hint that updates as the admin types. A selling price above the
   MRP is refused on the selling-price field. (The old "Or set a discount" helper, which
   only filled the selling price and was never stored, was removed 18-12-2026.)
   **Unit** (18-12-2026): each variant box has a required **Unit** select (red asterisk;
   piece, bundle, kg, dozen, pack, bunch, stem, box; a new row opens on piece), beside MRP, with Selling
   price and the "% off" hint on the next line. Price and stock count one unit. Messages:
   "Please choose a unit - what one price buys, e.g. bundle or kg." / "Please choose a unit
   from the list." The products table price cell shows "₹500 / bundle".
   **Photos** (18-12-2026): each variant box has up to 5 photos (`product_variant_images`).
   The file input takes several at once with previews; saved photos show with move
   earlier / later arrows and a remove (x), which is a checkbox behind its label so it
   works without a script (`public/admin/js/variant-photos.js` adds the arrows, the
   dimming and the in-browser limit: a 6th photo is refused with "A variant can have at
   most 5 photos."). Posts `variants[k][photos][]` (kept ids in page order, always one
   empty value first) and `variants[k][image_files][]` (new, added last). After a refused
   save the removals and order are kept and the new photos are marked "Please choose this
   photo again". One Save stores everything (`SyncVariantPhotosAction`).
3. **Gallery** - multi-upload with drag ordering and alt text
4. **Details** - contains-list repeater, description, care instructions
5. **Related** - manual product picker

Since 28-12-2026 the form also has **Details and labels**, **Availability and booking** (on sale from / until,
lead time, delivery dates) and **Search engines** (page address, title, description), each variant has minimum
quantity, step and stems per pack, and an existing product has **Duplicate**, **Archive** and **Restore**. The
list has a Label filter and Archived under Status. Changing a page address breaks old links to it.

**Category** is one dropdown over `products.category_id`; a switched-off category is listed
with "(off)" (`CategoryRepository::productFormOptions()`).

Money inputs accept rupees and store paise. The conversion happens once, in the form
request - never store what the user typed.

**In stock** is units on hand. With none available the shop shows Out of Stock and Add to
Cart is disabled; stock is reserved at placement and deducted at confirmation. A
variant at or below `catalog.low_stock_threshold` shows a "`n` left" pill beside its
on-sale pill, and the count drops by the quantity sold when an order is confirmed. The
field is only applied when it is submitted, so the on-sale toggle - which posts no stock -
cannot reset a count to zero.
A changed count is recorded in the stock history as "Adjusted - Changed on the product form", and may not go
below what is reserved. "Stock history" next to a variant opens its stock page.

## Stock

Built 25-12-2026, **not tested**. Catalogue > Stock, `/admin/catalog/stock`, ability `stock.manage`
(Super admin, Manager, Catalogue manager, Operations).

**List** (`StockTable`): product and variant, SKU, in stock, reserved, available, stock level, edit icon.
Filters: stock level (in, low, out), category, on / off sale. Search by product, variant or SKU. Export
only. No delete or Active switch here: a variant belongs to its product's form.

**A variant's page:** the figures now; a form to add or take out stock (what happened \*, quantity \*, reason \*,
remarks); and its history (`StockMovementsTable`) with type and date filters, search by order, reason or
remarks, and export. The history has no Action column: a line is never edited, deleted or imported. A mistake
is put right with "Count was too low" or "Count was too high".

Orders write "Reserved for an order", "Sold", "Reservation released" and "Returned to stock" by themselves, with
the order number and "System"; who moved the order is in the order's history.

## Reviews moderation

Queue of `pending` reviews: product, customer, rating, body, verified badge, submitted at.
Actions: approve, reject. Approval recalculates the product rating aggregates.
Filters: status, rating, product, verified.

## Import / export

Products and variants import from CSV / XLSX / XLS with per-row validation and an error
report. A failed batch writes nothing.

The products sheet has a **Unit** column (after MRP): the unit of the variant the row's price
describes (the default, else the cheapest active one). Unlike price and stock it **imports
back**, onto that same variant (`SetDisplayVariantSellingAction`): the key or the label, any
case ("KG", "Bundle", "bundles"); a blank cell means piece; anything else refuses the row. A
sheet without the column leaves every unit alone.

New columns since 28-12-2026 (`Imports\ProductSheet`): flower type, variety, grade, the three labels, min quantity,
quantity step, stems per pack (quoted variant, like Unit), on sale from / until, lead time, delivery date rule and
dates, page address, page title, page description. A sheet without a column leaves it alone.

Variant photos are **not** imported or exported through sheets: they are uploaded in each
variant's box on the product form.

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

## Questions and reported content (25-12-2026, not tested)

**Questions** (`/admin/questions`, `catalog.questions`): `QuestionsTable` opens on the waiting ones,
oldest first; filters state and answered. Each row: Answer / Open, Publish, Turn down. The question's
page holds the answer with "Save and publish" and "Save"; a blank answer removes the one there is. A
question may be published without an answer. Export only.

**Reported content** (`/admin/reported`, `catalog.reviews`): `ReportsTable` opens on the waiting ones;
filters state and kind. **Take down** turns a review down (its rating leaves the average), turns a
question down, or removes an answer and leaves its question. **Keep** changes nothing on the shop.
Either one closes every open report about the same item. Export only.

The words on the shop, the report reasons included, are Settings > Product questions.
