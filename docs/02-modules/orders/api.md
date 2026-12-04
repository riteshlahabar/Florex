# Orders - API

Prefix `/api/v1`. All routes require a Sanctum token.

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/orders/quote` | Dry run - totals and blocking errors, writes nothing |
| `POST` | `/orders` | Place the order, returns the Razorpay order to pay |
| `GET` | `/orders` | Customer order list, paginated |
| `GET` | `/orders/{orderNumber}` | Detail - **scoped to the authenticated user** |
| `GET` | `/orders/{orderNumber}/tracking` | Status timeline |
| `POST` | `/orders/{orderNumber}/cancel` | Cancel while still permitted |

Orders are addressed by `order_number`, not by `id` - it is the identifier the customer
actually sees, and it avoids exposing a sequential primary key.

## `POST /orders` request

`address_id` or inline address fields, `delivery_date` (`dd-mm-yyyy`), `delivery_slot_id`,
`special_instructions`, `coupon_code`.

## `POST /orders` response

The created order plus the Razorpay order payload the client needs to open the SDK. The
order is in `pending_payment` at this point - **it is not a sale yet**.

## Error codes

| Code | HTTP | Meaning |
|---|---|---|
| `PIN_NOT_SERVICEABLE` | 422 | PIN deactivated since the customer checked |
| `DATE_NOT_ELIGIBLE` | 422 | Lead time, advance window or blackout date |
| `SLOT_UNAVAILABLE` | 422 | Slot filled since the customer chose it |
| `COUPON_INVALID` | 422 | Expired, limit reached or minimum not met |
| `PRICE_CHANGED` | 409 | A variant price changed; the response carries new totals |
| `CART_EMPTY` | 422 | |
| `ORDER_NOT_CANCELLABLE` | 422 | Past the cancellation cutoff |

`PRICE_CHANGED` is a 409 on purpose - the client must show the new total and get a fresh
confirmation rather than silently charging a different amount.

## Status wording

The API returns both a machine `status` and an admin-managed `status_label`. The label for
`awaiting_confirmation` must never read as confirmed - business rule 5.

## Security

`/orders/{orderNumber}` is an IDOR surface. Lookups always resolve through a user-scoped
Repository method. An admin viewing any order uses the admin routes, not these.
