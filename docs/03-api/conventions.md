# API Conventions

Prefix `/api/v1`. Versioned from day one - the Flutter app ships to stores and old
versions keep calling the contract they were built against.

## Response envelope

Success:

```
{ "data": { ... }, "meta": { ... } }
```

Paginated:

```
{ "data": [ ... ], "meta": { "current_page": 1, "per_page": 20, "total": 134, "last_page": 7 } }
```

Error:

```
{ "error": { "code": "SLOT_UNAVAILABLE", "message": "That slot is full.", "errors": { "delivery_slot_id": ["That slot is full."] } } }
```

`code` is a **stable string**, never renumbered. The Flutter client switches on `code`,
never on `message` - messages are admin-editable and translatable.

## HTTP status usage

| Status | Used for |
|---|---|
| 200 | Success |
| 201 | Resource created |
| 401 | Missing or invalid Sanctum token |
| 403 | Authenticated but not permitted |
| 404 | Not found, or not owned by the caller |
| 409 | Conflict needing fresh confirmation, for example `PRICE_CHANGED` |
| 422 | Validation or business-rule failure |
| 429 | Rate limited |

A resource the caller does not own returns **404, not 403** - a 403 confirms the record
exists, which leaks information on `/{id}` routes.

## Money

Never a bare number. Always paise plus a display string, so the client does no currency
maths:

```
{ "paise": 79500, "display": "INR 795" }
```

## Image uploads

`multipart/form-data`. JPG, PNG or WebP, under 2 MB (`App\Support\Images\ImageStore`), with
field-specific `VALIDATION_FAILED` messages. The server picks a random file name; responses
carry an **absolute** URL (e.g. `avatar_url`), or null.

## Dates

- Human fields: `dd-mm-yyyy` and `dd-mm-yyyy HH:mm`, already in **IST**
- Machine fields: an ISO value alongside, for date pickers and sorting

Both are provided, so the client never parses or shifts a timezone.

## Pagination

Page-based, `page` and `per_page`. `per_page` is capped server-side.

## Rate limiting

Throttles on auth, PIN lookup, coupon validation, the contact form and the profile photo. Responses carry
standard rate-limit headers.

## Field errors

`errors` is keyed by field name so the client can highlight the offending input - the same
per-field requirement the web forms follow.

---

## Stable error codes

The complete list lives in `App\Support\Api\ErrorCode`. A code is never renamed or
reused once shipped; a new failure gets a new code. Switch on these, never on `message`.

| Code | Status | Meaning |
|---|---|---|
| `VALIDATION_FAILED` | 422 | One or more fields are invalid; see `errors` |
| `UNAUTHENTICATED` | 401 | Missing, expired or revoked Sanctum token |
| `FORBIDDEN` | 403 | Authenticated but not permitted |
| `NOT_FOUND` | 404 | No such record, **or** not owned by the caller |
| `METHOD_NOT_ALLOWED` | 405 | Wrong verb for the path |
| `RATE_LIMITED` | 429 | Throttled; honour `Retry-After` |
| `SERVER_ERROR` | 500 | Unexpected; the real message is never exposed |
| `SERVICE_UNAVAILABLE` | 503 | A dependency is not configured or is down |
| `OTP_INVALID` | 422 | Wrong code, no live code, or a code issued for another address |
| `OTP_EXPIRED` | 422 | The code's window has closed; ask for a new one |
| `OTP_ATTEMPTS_EXCEEDED` | 422 | Too many wrong guesses; that code is finished |
| `OTP_THROTTLED` | 422 | A code was just sent to that address; carries `error.retry_after` seconds |
| `OTP_SEND_FAILED` | 422 | The mail server would not accept it - check Settings > Mail |
| `CUSTOMER_DISABLED` | 422 | An admin has disabled this customer |
| `ACCOUNT_HAS_OPEN_ORDERS` | 422 | The account cannot be deleted while an order or a refund is open |
| `PIN_NOT_SERVICEABLE` | 422 | Rule 2 — the PIN is not an admin-configured one |
| `DATE_NOT_ELIGIBLE` | 422 | Rule 1 — outside the lead time / advance window, or blacked out |
| `SLOT_UNAVAILABLE` | 422 | Rule 4 — the slot is full, inactive, or not running on that date (outside its date range) |
| `CART_EMPTY` | 422 | Nothing to place |
| `VARIANT_UNAVAILABLE` | 422 | A line's variant went inactive or out of stock |
| `COUPON_INVALID` | 422 | Not found, not started, expired, a limit was reached, or not for these products or this customer |
| `QUANTITY_NOT_ALLOWED` | 422 | Under the variant's minimum quantity or not on its step (field `quantity`) |
| `REVIEW_ALREADY_SUBMITTED` | 422 | One review per customer per product |
| `INVALID_REVIEW_RATING` | 422 | Rating outside 1-5 |
| `ALREADY_REPORTED` | 422 | One report per customer for each review, question or answer |
| `INVALID_CONTACT_TOPIC` | 422 | Topic is not on the admin-configured list |
| `PRICE_CHANGED` | **409** | The total moved since the quote — show both totals, re-confirm |
| `ILLEGAL_STATUS_TRANSITION` | 422 | The order is not in a state that allows this |
| `ORDER_NOT_CANCELLABLE` | 422 | Past the cancellation cutoff, or already progressed |
| `ONLINE_PAYMENT_UNAVAILABLE` | 422 | Razorpay is not enabled (`RAZORPAY_ENABLED`) or not configured; on `payment_method` |
| `TOO_MANY_OPEN_ORDERS` | 422 | The customer already holds `orders.max_open_per_customer` (default 3) orders awaiting payment - pay for one or let it expire first |
| `ORDER_ALREADY_PAID` | 422 | Pay now: nothing to pay |
| `ORDER_EXPIRED` | 422 | Pay now: the payment window is over |
| `ORDER_CANCELLED` | 422 | Pay now: the order was cancelled or rejected |
| `ORDER_NOT_PAYABLE` | 422 | Pay now: an old order that is not paid online |
| `PAYMENT_VERIFICATION_FAILED` | 422 | The Razorpay signature, amount or currency is not right, or the payment failed |
| `PAYMENT_PENDING` | 422 | A genuine payment not captured yet; wait, do not pay again |
| `WEBHOOK_SIGNATURE_INVALID` | **400** | The webhook signature did not verify, or no webhook secret is set |

`PRICE_CHANGED` is a 409 on purpose. It carries two
extra keys so the client can show the old and the new amount side by side:

```
{ "error": { "code": "PRICE_CHANGED", "message": "...",
             "expected_total": { "paise": 79500, "display": "₹795" },
             "actual_total":   { "paise": 84500, "display": "₹845" } } }
```

## Throttles

Defined in `App\Support\Api\RateLimits`. An authenticated caller is counted as a person;
everyone else by IP, so one busy network cannot throttle a whole building of customers.

| Limiter | Limit | Applied to |
|---|---|---|
| `api` | 90 / min | every `/api/v1` route |
| `auth` | 8 / min | `POST /auth/otp/send`, `POST /auth/otp/verify`, `POST /auth/refresh`, `POST /me/deletion/code`, `POST /me/deletion` |
| `pincode` | 30 / min | `GET /delivery/check/{pincode}` |
| `coupon` | 10 / min | `POST /coupons/validate`, `POST /cart/coupon` |
| `contact` | 3 / 10 min | `POST /content/contact` |
| `avatar` | 10 / min | `POST /me/avatar`, `DELETE /me/avatar` |
| `payment` | 10 / min | `POST /orders/{orderNumber}/pay`, `POST /payments/verify` |
| `webhook` | 120 / min | `POST /webhooks/razorpay`, instead of `api` |

## Where this is implemented

| Concern | File |
|---|---|
| The envelope, built in one place | `app/Support/Api/ApiResponse.php` |
| Stable codes | `app/Support/Api/ErrorCode.php` |
| Exception → envelope, registered once | `app/Support/Api/ApiExceptionRenderer.php` |
| Throttles | `app/Support/Api/RateLimits.php` |
| The `api/v1` prefix and the renderer | `bootstrap/app.php` |
| Routes, split per module | `routes/api.php` → `routes/api/v1/*.php` |

## Guest carts — the `X-Cart-Token` header

Catalogue browsing and cart building work unauthenticated, and the API is stateless (no
session cookie), so a guest cart cannot be identified from the request alone. The client
carries an opaque token:

1. A guest's first cart call creates a cart and returns the token in `meta.cart_token`
   **and** the `X-Cart-Token` response header.
2. The client sends it back as `X-Cart-Token` on every later cart call.
3. After sign-in, `POST /cart/merge` (authenticated, token still in the header) folds
   that guest cart into the customer's own.

The token is 40 random alphanumeric characters. It is the only thing protecting a guest
cart, so it is not derived from anything predictable; a malformed header is ignored and a
fresh cart issued rather than trusted.

**An authenticated caller's cart is always found by user id and the header is ignored.** A
stale token kept from before sign-in cannot redirect a signed-in customer's reads or
writes to a guest cart.

### Implementation note for guest-capable routes

`/cart*` carries no `auth:sanctum` middleware, because guests must reach it. That has a
trap: without the middleware the **default guard is the session one**, so a bare
`$request->user()` returns `null` for a bearer token and a signed-in customer is treated
as a guest. Name the guard — `$request->user('sanctum')` — on any route that is public or
guest-capable. `CartResolver` and `App\Support\Api\RateLimits` both do.

## Cart totals are a preview

`GET /cart` and every cart mutation return the whole cart, including `totals`. Those are
**not binding**:

- The delivery charge is only included when the caller passes `?pincode=`, because it
  depends on the PIN.
- Lines report both `unit_price` (snapshotted when added) and `current_unit_price` (what
  the variant costs now), with `price_changed` when they differ. The line total and the
  subtotal use the **live** price, so a customer is never shown a total placement would
  refuse.
- `is_available` is false for a variant withdrawn after it was added, and
  `has_unavailable_items` flags it at cart level.
- `is_in_stock` (boolean, added 18-12-2026) says whether the line's variant has stock not
  held by other orders (`stock - reserved_stock > 0`), the same definition as the product
  API's per-variant `is_in_stock`. No count is sent. A client reads a missing value as in
  stock. Placement still re-checks and reserves stock under row locks.
- Products and variants (not cart lines) also carry `stock_status`: `in_stock`, `low_stock` or
  `out_of_stock` (added 25-12-2026).

Cart item shape:

```
{ id, quantity,
  variant: { id, name, sku, is_active } | null,
  product: { id, name, slug, image } | null,
  unit_price, current_unit_price, price_changed, line_total,
  is_available, is_in_stock }
```

Orders recalculates everything at placement, and a total that moved since the quote is
answered as `PRICE_CHANGED` (409).
