# Orders - API

Prefix `/api/v1`. All routes require a Sanctum token.

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/orders/quote` | Dry run - totals, available payment methods and blocking errors, writes nothing |
| `POST` | `/orders` | Place the order |
| `GET` | `/orders` | Customer order list, paginated; `?status=active\|past`, `?q=` |
| `GET` | `/orders/{orderNumber}` | Detail - **scoped to the authenticated user** |
| `GET` | `/orders/{orderNumber}/tracking` | Status timeline |
| `POST` | `/orders/{orderNumber}/pay` | Pay now, or again - see [payments/api.md](../payments/api.md) |
| `POST` | `/orders/{orderNumber}/cancel` | Cancel, or request it once processing has started |

Orders are addressed by `order_number`, not by `id` - it is the identifier the customer
actually sees, and it avoids exposing a sequential primary key.

## `GET /orders` query

| Param | Values | Notes |
|---|---|---|
| `status` | `active` \| `past` | `active` = awaiting_confirmation, confirmed, processing, quality_check, packed, delivery_assigned, dispatched, delivery_failed (`OrderStatus::activeValues()`); `past` = delivered, completed, rejected, cancelled, expired. Left out: every order. Anything else is a 422 with `error.errors.status` |
| `q` | text, max 30 | Part of an order number (`FX10015`, `1001`); `%` and `_` match literally. Combines with `status` |
| `per_page` | 1 - `api.pagination.max_per_page` | Default 10, clamped |

Always the caller's own orders; the filters only narrow them.

## `GET /orders` response - each order

`order_number`, `status`, `status_label`, `payment_status`, `payment_status_label`,
`payment_method`, `payment_method_label`, `total`, `item_count`, `delivery_date`,
`delivery_date_iso`, `placed_on`, `placed_on_iso`, and (added 18-12-2026, for the app's
current-order card so it needs no per-order tracking call):

| Field | Shape |
|---|---|
| `is_active` | bool - the status is in the active set |
| `delivery_slot_label` | string or null |
| `items` | the `OrderItemResource` rows: `id`, `product_name`, `variant_name`, `sku`, `quantity`, `unit_price`, `line_total`, `product_slug` (live, null if the product is gone), `is_reviewed` (the caller has reviewed that product) |
| `timeline` | status history, oldest first: `{ status, status_label, note, at, at_iso }` - the same rows as `/tracking` |
| `latest_update` | the last `timeline` entry, or null |

Items, slot and history are eager-loaded: the query count does not grow with the page size.

## `POST /orders` request

Inline address fields (see [customers/api.md](../customers/api.md#address-fields); `city`,
`district` and `state` are optional here), `delivery_date` (`dd-mm-yyyy`), `delivery_slot_id`,
`special_instructions`, `coupon_code`, `expected_total_paise`, `payment_method`.

`payment_method` is `razorpay`, the only method (D22): the quote's `payment_methods` is
`[{ "value": "razorpay", "label": "Online (Razorpay)" }]`, or `[]` while Razorpay is not set up.
Left out it means `razorpay`. Without Razorpay both get `ONLINE_PAYMENT_UNAVAILABLE`. Anything
else, `cod` included, is a `VALIDATION_FAILED` 422 on `payment_method`.

## `POST /orders` response

The created order, `awaiting_confirmation` with payment `pending` - **it is not a sale yet**.
It waits for its payment (`is_awaiting_payment`), which the client opens with `data.payment`
([payments/api.md](../payments/api.md)). With `RAZORPAY_BYPASS` on it comes back confirmed instead,
with `payment.required` false and `payment.test_mode` true.

`POST /orders/quote` also returns `payment_test_mode` (bool). Each of its `items` has `product_name`,
`variant_name`, `quantity`, `unit`, `unit_label`, `unit_label_plural` (added 29-12-2026, as on a cart line),
`unit_price`, `line_total`, `tax_rate_percent` and `tax`.

Orders carry `payment_method`, `payment_method_label`, `payment_status` and
`payment_status_label`. Show the labels. Orders placed as COD before 24-12-2026 are still returned,
with `payment_method` `cod` and the label "Cash on delivery"; unpaid, they read "Pay cash on delivery".

## Cancelling

While `is_cancellable`, the call cancels. `is_cancellable` comes from
`Orders\Support\CustomerCancellationRule`, the same rule `CancelOrderAction` and the website's
cancel button use: a status before processing, not an unpaid online order (that expires),
and before the cancellation cutoff. While `can_request_cancellation` (processing up
to delivery assigned) it files a request for an admin, and `cancellation_requested_on` is set. When
neither is possible because the cutoff has passed, `cancellation_closed_reason` says so in
the rule's words (the hours come from `orders.cancellation_cutoff_hours`); otherwise it is null. Read the
returned `status` to know which happened.

## Error codes

| Code | HTTP | Meaning |
|---|---|---|
| `PIN_NOT_SERVICEABLE` | 422 | PIN deactivated since the customer checked |
| `DATE_NOT_ELIGIBLE` | 422 | Notice, cut-off, advance window, weekday off, blackout date, or a product's lead time or dates |
| `QUANTITY_NOT_ALLOWED` | 422 | A cart line is under its product's minimum or not on its step |
| `SLOT_UNAVAILABLE` | 422 | Slot filled since the customer chose it |
| `COUPON_INVALID` | 422 | Expired, limit reached or minimum not met |
| `PRICE_CHANGED` | 409 | A variant price changed; the response carries new totals |
| `CART_EMPTY` | 422 | |
| `ONLINE_PAYMENT_UNAVAILABLE` | 422 | Razorpay is not configured |
| `TOO_MANY_OPEN_ORDERS` | 422 | `orders.max_open_per_customer` (default 3, 0 = off) unsettled orders already held |
| `RATE_LIMITED` | 429 | More than 5 placements a minute (`throttle:checkout`, per customer, web and app) |
| `ORDER_NOT_CANCELLABLE` | 422 | Past the cancellation cutoff |

`PRICE_CHANGED` is a 409 on purpose - the client must show the new total and get a fresh
confirmation rather than silently charging a different amount.

## Status wording

The API returns both a machine `status` and an admin-managed `status_label`. The label for
`awaiting_confirmation` must never read as confirmed - business rule 5. For an online order that was
never paid it reads "Awaiting payment", also in the timeline (`OrderAwaitsPayment`).

**Steps added on 25-12-2026.** `status` never carries a value the app does not know: it would show the
order as just placed. In every answer, timeline included, a new step reports the known step it
belongs to (`OrderStatus::apiValue()`), and `status_label` names the exact one:

| Step | `status` | `status_label` |
|---|---|---|
| Quality check | `processing` | Quality check |
| Delivery assigned | `packed` | Delivery assigned |
| Delivery failed | `dispatched` | Delivery failed |
| Completed | `delivered` | Completed |

So the timeline may hold two rows with the same `status`; show the labels.

**After a failed delivery** (25-12-2026) the order goes back: `status` can return from `dispatched` to
`packed`, and the timeline repeats steps. `delivery_date` and `delivery_slot` change when staff
reschedule; the timeline note says "Delivery rescheduled to dd-mm-yyyy, <slot>." The delivery person,
the failure reason, remarks and proof are never sent.

Internal notes and who made a change are never sent.

## Security

`/orders/{orderNumber}` is an IDOR surface. Lookups always resolve through a user-scoped
Repository method. An admin viewing any order uses the admin routes, not these.
