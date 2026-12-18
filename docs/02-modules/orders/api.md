# Orders - API

Prefix `/api/v1`. All routes require a Sanctum token.

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/orders/quote` | Dry run - totals, available payment methods and blocking errors, writes nothing |
| `POST` | `/orders` | Place the order |
| `GET` | `/orders` | Customer order list, paginated |
| `GET` | `/orders/{orderNumber}` | Detail - **scoped to the authenticated user** |
| `GET` | `/orders/{orderNumber}/tracking` | Status timeline |
| `POST` | `/orders/{orderNumber}/cancel` | Cancel, or request it once processing has started |

Orders are addressed by `order_number`, not by `id` - it is the identifier the customer
actually sees, and it avoids exposing a sequential primary key.

## `POST /orders` request

Inline address fields (see [customers/api.md](../customers/api.md#address-fields); `city`,
`district` and `state` are optional here), `delivery_date` (`dd-mm-yyyy`), `delivery_slot_id`,
`special_instructions`, `coupon_code`, `expected_total_paise`, `payment_method`.

`payment_method` is `razorpay` or `cod`, one of the `payment_methods` the quote returned
(`[{ value, label }]`, only what is available now). Left out it means `razorpay`, which is
what apps built before COD send; without Razorpay keys they get `ONLINE_PAYMENT_UNAVAILABLE`.

## `POST /orders` response

The created order, `awaiting_confirmation` with payment `pending` - **it is not a sale yet**.
A COD order waits for an admin. The Razorpay payload an online order needs is not built yet.

Orders carry `payment_method`, `payment_method_label`, `payment_status` and
`payment_status_label`. Show the labels: an unpaid COD order reads "Pay cash on delivery".

## Cancelling

While `is_cancellable`, the call cancels. `is_cancellable` comes from
`Orders\Support\CustomerCancellationRule`, the same rule `CancelOrderAction` and the website's
cancel button use: a status before processing, not an unpaid online order (that expires),
and before the cancellation cutoff. While `can_request_cancellation` (processing or
packed) it files a request for an admin, and `cancellation_requested_on` is set. Read the
returned `status` to know which happened.

## Error codes

| Code | HTTP | Meaning |
|---|---|---|
| `PIN_NOT_SERVICEABLE` | 422 | PIN deactivated since the customer checked |
| `DATE_NOT_ELIGIBLE` | 422 | Lead time, advance window or blackout date |
| `SLOT_UNAVAILABLE` | 422 | Slot filled since the customer chose it |
| `COUPON_INVALID` | 422 | Expired, limit reached or minimum not met |
| `PRICE_CHANGED` | 409 | A variant price changed; the response carries new totals |
| `CART_EMPTY` | 422 | |
| `ONLINE_PAYMENT_UNAVAILABLE` | 422 | Razorpay is not configured |
| `COD_UNAVAILABLE` | 422 | `checkout.cod_enabled` is off |
| `ORDER_NOT_CANCELLABLE` | 422 | Past the cancellation cutoff |

`PRICE_CHANGED` is a 409 on purpose - the client must show the new total and get a fresh
confirmation rather than silently charging a different amount.

## Status wording

The API returns both a machine `status` and an admin-managed `status_label`. The label for
`awaiting_confirmation` must never read as confirmed - business rule 5.

## Security

`/orders/{orderNumber}` is an IDOR surface. Lookups always resolve through a user-scoped
Repository method. An admin viewing any order uses the admin routes, not these.
