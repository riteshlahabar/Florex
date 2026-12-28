# Offers - Admin Screens

## Coupons list

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
import and export.

Columns: code, discount, minimum order, redemptions used against limit, window, status,
actions. Filters: status (active, draft, inactive, expired), type. A draft shows a Draft badge; switching it on
publishes it.

Each row, like Products and Colours:
- **Status**: the shared `x-admin.row-toggle` Active / Inactive switch, posting to
  `admin.offers.coupons.toggle` (flash: "CODE can no longer be used." / "can be used
  again."). An "Expired" badge sits beside it when the end date has passed.
- **Actions**: the edit icon and the `x-admin.row-delete` icon (same confirm dialog),
  `DELETE admin.offers.coupons.destroy`. `DeleteCouponAction` refuses a coupon with any
  redemption or any order naming it (`orders.coupon_id` - a rejected order loses its
  redemption but keeps the coupon) and tells the admin to switch it off instead, because
  order history must keep it. An unused coupon is deleted; carts holding it lose it.

All coupon routes sit behind `admin.can:offers.manage`.

## Coupon form

Code (stored uppercase), description, type, discount, minimum order, total usage limit,
per-customer limit, start and end, active. Laid out in two columns (`col-md-6`, one column
on phones); the active switch is full width.

Type reads **"Percent discount"** or **"Fixed amount discount"**. The one **Discount** field
is a percentage (whole number 1-100) for the first and rupees (above 0, stored as paise)
for the second; its help text follows the chosen type. There is **no maximum-discount cap**
(removed 18-12-2026): not in the form, the request, import/export or the discount maths. An
old sheet with a "Max discount (INR)" column still imports; the column is ignored.

Money fields accept rupees and store paise - converted once, in the form request.

**Who and what it covers** (28-12-2026): Discount applies to (all products, products from categories, chosen
products: `CouponProductPicker`, the shared `CatalogPicker`), Customer group (all, Individual, Business) and
Combine with offer prices. **Draft** sits under Usable. The sheet has Applies to (`all`, `category`, `manual`),
Products (SKUs), Category ids, Customer group and Combine with offer prices; Status also takes Draft. A sheet
without these columns leaves them as they are. A product or category a coupon names cannot be deleted.

## Coupon usage report

Redemptions per coupon: customer, order, discount granted, date. Exports to
CSV / XLSX / XLS.

Shows **net** usage - redemptions released by rejected or cancelled orders are excluded,
which is why usage is derived from the redemptions table rather than a counter.

## Offer collections

List: offer, shows, window, order, status, actions. Filters: shows, status (active,
inactive, expired - export writes Active / Inactive).

Each row, like Coupons:
- **Status**: the shared `x-admin.row-toggle` Active / Inactive switch, posting to
  `admin.offers.collections.toggle` (flash: "TITLE is no longer on the Offers page." /
  "is back on the Offers page."). An "Expired" badge sits beside it when the end date
  has passed.
- **Actions**: the edit icon (the add form, prefilled; same `OfferRequest` and
  `SaveOfferAction`) and the `x-admin.row-delete` icon (same confirm dialog),
  `DELETE admin.offers.collections.destroy`. `DeleteOfferAction` refuses an offer that a
  menu item URL, a banner button link or any string in a homepage section config points
  at (`/offers/{slug}`, relative or absolute; `/offers/rose` does not match
  `/offers/roses`) and tells the admin to switch it off instead. Otherwise the offer is
  deleted and its banner removed via `ImageStore::deleteIfUnused`. Products are chosen in
  `selection_config`, so there is no product link table to clear.

All offer routes sit behind `admin.can:offers.manage`.

Form (two columns, one on phones): title + order, banner image and description full width;
products shown, then categories + products; starts + ends; active switch.

### Product picker (18-12-2026)

There is **no SKU text box** on the form (owner, 18-12-2026). Products shown, Categories and
Products are the Livewire component `OfferProductPicker` (`admin.offers.offer-product-picker`,
registered in `OffersServiceProvider`), a subclass of the shared
`Catalog\Http\Livewire\Admin\CatalogPicker` (views `admin/pickers/catalog/`, also used by the
homepage product carousel):

- **Categories**: a dropdown with a search box and ticks; several can be chosen. Required (`*`)
  for "Products from categories", whose offer shows every active product in them. For
  "Hand-picked products" it is optional and only narrows the Products list.
- **Products** (hand-picked only, `*`): a dropdown with a search box (name or SKU, `%` and `_`
  literal via `LikeSearch`) listing the chosen categories' products, or every product; active
  and inactive alike (inactive marked "Off", hidden on the shop until switched on). Each row shows
  the name with the SKU as small text. At most 50 results, then "Showing the first 50, refine
  your search."
- Chosen categories and products show as chips with a remove button; products keep the order
  chosen, which is the Offers page order.
- Newest / Featured need no choice.

The component saves nothing. Hidden `category_ids[]` and `product_ids[]` inputs post with the
form, so one Save stores everything and `OfferRequest` validates: `product_ids` required for
hand-picked, `category_ids` for categories, each id must exist (messages "Choose at least one
product.", "One of those products no longer exists.", and the category equivalents), at most 200
of each. `SaveOfferAction` writes `selection_config` unchanged (`product_ids` / `category_ids`).
The chosen ids are `#[Locked]`; they change only through `toggleCategory` / `toggleProduct`, which
add an id only if it exists. After a failed save the picker re-reads old input and the session's
messages (opening the dropdown in error); editing loads the saved selection, including offers
saved from the old SKU box (stored as product ids). Livewire updates re-run `admin.can:offers.manage`
(persistent middleware) and the component also refuses an admin without that ability.

Search queries live in the read-only Catalog repositories `Admin\CategoryPickerRepository` and
`Admin\ProductPickerRepository`, reached from Offers only through the Catalog Actions
`SearchPickerCategoriesAction`, `FindPickerCategoriesAction`, `SearchPickerProductsAction` and
`FindPickerProductsAction`. The offers sheet import / export still lists product SKUs.

## Storefront impact

Offer collections drive the storefront Offers page, and can be referenced by a homepage
product-carousel section. Both are admin-managed, so adding a seasonal collection needs no
code change.

## Coupon banner (25-12-2026, not tested)

Settings > Offers page: the coupon to promote, the heading and the text of the banner at the top of the Offers
page. No code, no banner; it also disappears by itself when the coupon cannot be used any more.
