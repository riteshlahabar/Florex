# Orders Module

Namespace `Florex\Orders`.

The core of the application. Owns order placement, the **New orders decision on the admin dashboard**
(business rule 5), status history and customer-facing tracking.

## Responsibility

- Placing an order: re-pricing, re-validating every business rule, reserving the slot
- New `awaiting_confirmation` orders an admin confirms or cancels (dashboard New orders card)
- Status transitions with full history
- Internal staff notes and the packing slip
- Customer order list, detail and tracking
- Cancellation

## Not its responsibility

- Taking payment (`Payments` module - Orders hands off and listens for the result)
- Serviceability, dates and slots (`Delivery` module - Orders calls into it)
- Coupon validity (`Offers` module)
- Sending notifications (`Notifications` listens to order events)

## The rule that shapes this module

**Business rule 5: a paid order is not a confirmed sale.** Payment success moves an order
to `awaiting_confirmation`, where a human reviews stock and date availability. Rejection
refunds the customer and releases the slot.

Customer-facing copy must never say confirmed while an order is awaiting confirmation.

## Order numbers

`FX` plus a sequential counter, for example `FX10248`. Generated inside the placement
transaction so there are no gaps from failed attempts.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |

State machine: [order-lifecycle.md](../../01-architecture/order-lifecycle.md)
