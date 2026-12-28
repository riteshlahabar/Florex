# Notes for the Flutter Client

The app design is pending, but the contract is not. This is what the backend guarantees so
the app can be built against it.

## State management

Pick **one** of Riverpod, BLoC or GetX for the project and use it consistently. Per the
global standard, this is an app-side decision; the backend is unaffected.

## Dio setup

- Base URL per environment
- `Authorization: Bearer <sanctum token>` interceptor
- `X-Cart-Token` header for the guest cart before sign-in
- An interceptor that catches 401, calls `POST /auth/refresh` once, and retries - with a
  guard so a failed refresh does not loop

## Error mapping

Switch on `error.code`, **never** on `error.message` - messages are admin-editable.

```
PIN_NOT_SERVICEABLE  -> show on the PIN field
DATE_NOT_ELIGIBLE    -> clear the date, refetch /delivery/dates, show the message (it may name a product)
QUANTITY_NOT_ALLOWED -> show on the quantity field; start at min_quantity, move by quantity_step
SLOT_UNAVAILABLE     -> refetch /delivery/slots, prompt a new choice
COUPON_*             -> show on the coupon field with the server message
PRICE_CHANGED        -> show the new total, require fresh confirmation
ONLINE_PAYMENT_UNAVAILABLE -> no order can be placed now, show the message
TOO_MANY_OPEN_ORDERS -> show the message, link to the orders list
PAYMENT_PENDING      -> "checking your payment", poll GET /payments/{orderNumber}, no Pay now
PAYMENT_VERIFICATION_FAILED -> show the message; the order is not paid
ORDER_ALREADY_PAID, ORDER_EXPIRED, ORDER_CANCELLED, ORDER_NOT_PAYABLE -> refetch the order, hide Pay now
```

`errors` is keyed by field name, so inline field highlighting works the same way as the
web forms.

## Money

Never compute totals on the client. Every money value arrives as `{ paise, display }` -
render `display`, keep `paise` for comparisons only.

## Dates

Every timestamp arrives both as `dd-mm-yyyy HH:mm` in **IST** and as an ISO value. Render
the formatted one, use the ISO one for pickers. Do not apply a timezone offset - the
server has already done it.

## Home screen is server-driven

`GET /content/home` returns ordered, typed sections with resolved data. Switch on `type`
and render.

**Skip an unknown `type` silently.** A new section type added in admin must not crash an
older app version in the store.

## Cold start

Call `GET /content/bootstrap` once - settings, menus, banners and home sections in one
round trip, with an `ETag` so a warm start is a 304.

## Images

Images arrive as a size map. Pick by display size; never load the full-resolution webp
over mobile data.

## Auth

FLOREX issues the one-time code and emails it, so the app talks to two endpoints and
needs no auth SDK at all:

1. `POST /auth/otp/send` with `{ email }` - the response carries `resend_in`,
   `expires_in_minutes` and `code_length`. **Read `code_length`** rather than hardcoding
   six; it is an admin setting (4-8) and the server's own validation follows it.
2. `POST /auth/otp/verify` with `{ email, code }` plus an optional `name` for a
   first-time customer - returns the Sanctum token.

The address is the identity, the phone number on `user` is nullable, and `PATCH /me`
accepts `name` and `phone` but not `email`. Map these codes in the Dio error layer:
`OTP_INVALID`, `OTP_EXPIRED`, `OTP_ATTEMPTS_EXCEEDED`, `OTP_THROTTLED` (its envelope
carries `error.retry_after` seconds - drive the resend countdown from it) and
`OTP_SEND_FAILED`. Registration is not a separate flow: the same two steps sign a new
customer up. See [authentication.md](authentication.md).

## Push

Register the FCM token at `POST /devices` after sign-in, deregister on logout. Push
payloads carry an `action` object for deep-linking from a cold start.

## Order state wording

Use the `status_label` the API returns, not a locally mapped string. The label for
`awaiting_confirmation` must never read as confirmed - business rule 5. An online order that was
never paid reads "Awaiting payment" for it, in the timeline too. The finer steps added on 25-12-2026
(quality check, delivery assigned, delivery failed, completed) come under a `status` the app already
knows; only the label names them. See [orders/api.md](../02-modules/orders/api.md#status-wording).
After a failed delivery an order may go back from `dispatched` to `packed`, with a new date and slot.

The payment is worded the same way: show `payment_status_label` and
`payment_method_label`, never `payment_status` or `payment_method`.

## Payment methods

Offer only the `payment_methods` in the quote and send the chosen `value` as
`payment_method`. An empty list means no order can be placed. When the quote's `payment_test_mode`
is true, say on the checkout screen that this is test mode and no money is taken.

## Paying

1. `POST /orders` returns the order with `payment` inside `data`. The cart is empty from here on.
2. `payment.required` false: go to the order screen. `payment.test_mode` true: say no money was taken.
3. `payment.required` true with a `razorpay_order_id`: open the Razorpay plugin with `key_id`,
   `razorpay_order_id` as `order_id`, `amount_paise`, `currency`, `name` and `prefill`. Never keep a
   key in the app.
4. `razorpay_order_id` null: Razorpay was not reachable. Show the order with a Pay now button.
5. Plugin success: `POST /payments/verify` with its three values. **Only the answer says the order is
   paid**, never the plugin.
6. Plugin error or closed: the order stays `is_awaiting_payment`. Pay now is
   `POST /orders/{orderNumber}/pay`, which returns the same shape; use its fresh `payment` each time,
   and check `required` again - an earlier payment may have been found.
7. Offer Pay now while `is_awaiting_payment` is true and `expires_at` has not passed. `expires_at`
   comes only with `payment`.

## Version gate

`GET /app/version` returns the minimum supported version per platform. Prompt or force an
update when below it.

## Guest flow

Browsing, PIN checking and cart building work without auth. Sign in at checkout, then call
`POST /cart/merge` to carry the guest cart over.

## Addresses

Form and display order: Address, Area / Locality, City / Village, Landmark (optional),
District, State, PIN code. `addressLines()` in `lib/core/types/address_format.dart` mirrors
the server's `AddressFormat`; never join address parts anywhere else. Send `landmark` even
when blank, so clearing it on an edit is saved.
