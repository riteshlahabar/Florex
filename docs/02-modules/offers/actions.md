# Offers - Actions

## `ValidateCouponAction`

The single source of coupon truth. Input: code, cart subtotal, user, and the cart's lines (`CouponLine`). Checks:

1. The code exists, `is_active` and not `is_draft`
2. Now is within `starts_at` and `ends_at`
3. The customer is of the coupon's `customer_type`, when it has one
4. It covers at least one line (`Support\CouponCoverage`)
5. What it covers meets `min_order_paise`
6. Total redemptions are below `usage_limit`
7. This customer redemptions are below `per_user_limit`

The discount is worked out on the covered lines only, and only those lines' tax goes down
(`CouponEvaluation::covers()`, used by `CalculateCartTotalsAction` and `PriceOrderAction` alike). A limited
coupon checked without lines covers nothing.

Returns the discount in paise, or a specific failure reason so the storefront can show a
field-level message rather than a generic rejection.

Called from `ApplyCouponAction` in `Cart` **and again** inside `PlaceOrderAction`.

## `CalculateDiscountAction`

- `percent`: `subtotal_paise * value / 100`, never more than the subtotal (no cap since 18-12-2026)
- `fixed`: `value` paise, never more than the subtotal

Integer maths throughout. Rounding is floor, so a percent discount is always a whole
number of paise.

## `HoldCouponAction`

The first query of the order transaction. Locks a coupon that has a usage limit, so orders with
it are counted one at a time and the last use cannot be taken twice.

## `RedeemCouponAction`

Called inside the order transaction. Writes a `coupon_redemptions` row with the discount
actually granted. The unique `order_id` makes a retried placement safe.

## `ReleaseCouponRedemptionAction`

Deletes the redemption when an order is rejected or cancelled, so a customer is not
charged a use for an order FLOREX refused.

This is why usage is derived from the redemptions table rather than a counter column - a
counter would drift on every rejection.

## `ListOffersAction`

Active offer collections for the storefront Offers page, within their date window,
ordered.

## `GetOfferProductsAction`

Resolves an offer `selection_type` into products:

- `manual` - the product ids in `selection_config`
- `category` - active products in the configured categories
- `newest` - most recently added
- `featured` - products flagged featured

## Admin-facing

`CreateCouponAction`, `UpdateCouponAction`, `CreateOfferAction`, `UpdateOfferAction`,
`ExportCouponUsageAction` (CSV / XLSX / XLS).

Changing a coupon value does not alter discounts already granted - those are recorded on
the order and in the redemption row.

## `GetBannerCouponAction`

The coupon named in Settings > Offers page (`offers.banner_coupon_code`), or null when there is none or it is
switched off, outside its dates or fully claimed. Read by the Offers page only.
