# Offers Module

Namespace `Florex\Offers`.

Owns coupons, their redemption records, and curated offer collections.

## Responsibility

- Coupon definition and validity rules
- Redemption tracking and per-customer limits
- Offer collections - the storefront Offers page

## Not its responsibility

- Storing the chosen coupon on a cart (`Cart` holds `coupon_id`)
- Applying the discount to an order (`Orders` does, calling this module to validate)

## Key rule

A coupon is validated **twice**: once when applied to the cart, and again inside
`PlaceOrderAction`. A coupon can expire, hit its usage limit, or stop meeting the minimum
order value between the two moments.

Discount is always computed in **paise** and never exceeds the subtotal. There is no
maximum-discount cap (removed 18-12-2026).

## Prototype reference

The prototype demonstrates `FLOREX10` for 10 percent off, and an Offers and Collections
page. Both are admin-managed, not hardcoded.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
