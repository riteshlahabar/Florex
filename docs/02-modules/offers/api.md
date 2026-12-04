# Offers - API

Prefix `/api/v1`.

| Method | Path | Auth | Purpose |
|---|---|---|---|
| `GET` | `/offers` | public | Active offer collections |
| `GET` | `/offers/{slug}` | public | One collection with its products |
| `POST` | `/coupons/validate` | Sanctum | Check a code against the current cart |

Coupons are applied through `POST /cart/coupon` in the `Cart` module. This validate
endpoint exists so the client can give immediate feedback as the customer types, without
mutating the cart.

## `POST /coupons/validate`

Request: `code`.

```
valid     -> true
code      -> "FLOREX10"
discount  -> { paise: 7950, display: "INR 79.50" }
message   -> "10 percent off applied"
```

On failure, `valid` is false with a **specific** reason, so the storefront shows a
field-level message:

| Code | Meaning |
|---|---|
| `COUPON_NOT_FOUND` | No such code |
| `COUPON_EXPIRED` | Outside the date window |
| `COUPON_INACTIVE` | Disabled by the admin |
| `COUPON_MIN_ORDER` | Subtotal below the minimum - the message carries the shortfall |
| `COUPON_USAGE_LIMIT` | Global limit reached |
| `COUPON_USER_LIMIT` | This customer limit reached |

A generic rejection is not acceptable here - a customer who is INR 50 short of the minimum
should be told that, since it usually converts.

## Note

Validation at this endpoint is advisory. `PlaceOrderAction` re-validates, and may return
`COUPON_INVALID` if the coupon lapsed in between.
