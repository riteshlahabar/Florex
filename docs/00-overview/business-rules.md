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

## 3. Razorpay or cash on delivery

Changed 13-12-2026; it was prepaid only. Payment methods: **UPI, Credit/Debit Card, Net
Banking** via **Razorpay**, and **cash on delivery**.

- Online payment is offered only while the Razorpay keys are configured, cash on delivery
  only while `checkout.cod_enabled` is on. `PlaceOrderAction` refuses anything else.
- A COD order waits for an admin and is paid only when the cash is recorded as collected.
- The server creates the Razorpay order and **verifies the payment signature**.
- A **webhook** is mandatory: mobile clients frequently die mid-payment.
- A client-reported "payment success" is never trusted.

Customer copy must never call a cash order paid before the cash is collected.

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

- A placed, paid order enters **`awaiting_confirmation`** - it is not a confirmed sale.
- An admin reviews it on the dashboard's **New orders** card and either confirms or cancels it (with a reason). An unapproved COD order is auto-rejected.
- **Rejection triggers a refund** via Razorpay and notifies the customer.
- Customer-facing copy must never imply the order is confirmed before an admin confirms.

Prototype wording: *"Final stock and date availability are confirmed by FLOREX before
order acceptance."*

See [order-lifecycle.md](../01-architecture/order-lifecycle.md) for the full state machine.
