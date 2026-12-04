# Offers - Admin Screens

## Coupons list

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
import and export.

Columns: code, type, value, minimum order, redemptions used against limit, window, active.
Filters: active, type, date window, exhausted.

## Coupon form

Code (stored uppercase), description, type (percent or fixed), value, minimum order,
maximum discount cap, total usage limit, per-customer limit, start and end, active.

Money fields accept rupees and store paise - converted once, in the form request.

The form warns when a percent coupon has no `max_discount_paise`, since an uncapped
percentage on a large order is usually a mistake.

## Coupon usage report

Redemptions per coupon: customer, order, discount granted, date. Exports to
CSV / XLSX / XLS.

Shows **net** usage - redemptions released by rejected or cancelled orders are excluded,
which is why usage is derived from the redemptions table rather than a counter.

## Offer collections

List: title, selection type, products count, window, order, active.

Form: title, slug, banner image, description, selection type
(manual, category, newest, featured), the matching selection config, date window, order,
active.

Manual selection uses a product picker; category selection uses a category picker.

## Storefront impact

Offer collections drive the storefront Offers page, and can be referenced by a homepage
product-carousel section. Both are admin-managed, so adding a seasonal collection needs no
code change.
