# The Five Business Rules

These drive the schema, the API and the UI. Breaking any of them is a bug, not a
preference. All five are enforced in **Actions**, so web and app behave identically.

---

## 1. Advance pre-booking only

No same-day delivery. No instant delivery. Customers choose a **future** date.

- A configurable **minimum lead time** (days) blocks dates too close to today.
- A configurable **maximum advance window** blocks dates too far out.
- Admin-managed **blackout dates** block specific days.
- Validated server-side at order placement, not just in the date picker.

Prototype wording: *"Advance booking only. Same-day / instant delivery is not available."*

## 2. PIN-gated delivery

Delivery is limited to **admin-configured Nashik PIN codes**.

- Checked on the **product detail page** (the "Select delivery location" CHECK control).
- Re-validated at **checkout** and again at **order placement**.
- An unserviceable PIN must block the order, with a clear field-level message.
- Never trust a client-supplied serviceability flag.

Prototype wording: *"Delivery is limited to FLOREX configured Nashik PIN codes."*

## 3. Prepaid online only, through Razorpay

Changed 24-12-2026 (D22): there is no cash on delivery. Payment methods: **UPI,
Credit/Debit Card, Net Banking**, all via **Razorpay**.

- Online payment is offered only while Razorpay is enabled and its keys are configured.
  Without it no order can be placed: `PlaceOrderAction` refuses.
- `payment_method=cod` is a validation error on web and API.
- Orders placed as COD before the change stay in the database and still open, labelled
  "Cash on delivery". Nothing can create, approve or collect one any more.
- The server creates the Razorpay order and **verifies the payment signature**.
- A **webhook** is mandatory: mobile clients frequently die mid-payment.
- A client-reported "payment success" is never trusted.

## 4. Date and time slot, capacity-limited

Three slots in the prototype, but slots are **admin-defined** (label, window, capacity):

| Slot | Window |
|---|---|
| 1 | 9:00 AM to 12:00 PM |
| 2 | 12:00 PM to 3:00 PM |
| 3 | 3:00 PM to 6:00 PM |

- Each date-plus-slot pair has a **capacity**; slots can sell out.
- Capacity is enforced by a **locked counter row** (`slot_bookings`), not by counting
  orders optimistically - two simultaneous checkouts must not both take the last place.
- A full slot must disappear from, or be disabled in, the available-slots response.

## 5. FLOREX confirms stock before accepting the order

**This is the rule most easily missed.** Checkout is not the end of the funnel.

- A placed order enters **`awaiting_confirmation`** with payment pending - it is not a confirmed sale.
- Its verified payment confirms it; unpaid, it expires after `orders.payment_window_minutes`.
- Staff see every paid order on the dashboard's **New orders** card, get an email alert for it, and
  either start it or cancel it (with a reason).
- **Cancelling a paid order asks for a refund** via Razorpay and notifies the customer.
- Customer-facing copy must never imply the order is confirmed before its payment is verified.

Prototype wording: *"Final stock and date availability are confirmed by FLOREX before
order acceptance."*

See [order-lifecycle.md](../01-architecture/order-lifecycle.md) for the full state machine.
