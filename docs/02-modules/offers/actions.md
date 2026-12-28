# Offers - Actions

## `ValidateCouponAction`

The single source of coupon truth. Input: code, cart subtotal, user. Checks:

1. The code exists and `is_active`
2. Now is within `starts_at` and `ends_at`
3. Subtotal meets `min_order_paise`
4. Total redemptions are below `usage_limit`
5. This customer redemptions are below `per_user_limit`

Returns the discount in paise, or a specific failure reason so the storefront can show a
field-level message rather than a generic rejection.

Called from `ApplyCouponAction` in `Cart` **and again** inside `PlaceOrderAction`.

## `CalculateDiscountAction`

- `percent`: `subtotal_paise * value / 100`, never more than the subtotal (no cap since 18-12-2026)
- `fixed`: `value` paise, never more than the subtotal

Integer maths throughout. Rounding is floor, so a percent discount is always a whole
number of paise.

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
