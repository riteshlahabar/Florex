# Cart - Admin Screens

Carts are operational data, not content. The admin reads them, and does not edit them.

## Abandoned carts

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
export.

Columns: customer or guest, items count, cart value, coupon applied, created, last
updated.
Filters: value range, date range, has customer, has coupon.

Useful for the abandoned-cart nudge in the `Notifications` module, and for spotting
checkout friction - a pile of carts with a coupon applied but no order usually means a
coupon or serviceability failure at the last step.

## Wishlist report

Most wishlisted products, with counts. Read-only. Drives stocking decisions.

## Deliberately absent

- No editing a customer cart. Changing what someone is about to buy from under them is not
  a feature
- No manual order creation from a cart - orders come from the customer paying

## Settings

| Setting | Meaning |
|---|---|
| `cart.expiry_days` | When an untouched cart is pruned |
