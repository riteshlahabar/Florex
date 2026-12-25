# Payments Module

Namespace `Florex\Payments`.

Owns the Razorpay integration: creating gateway orders, **verifying payments
server-side**, handling the webhook, and issuing refunds.

## Responsibility

- Create a Razorpay order for a placed FLOREX order
- Verify the payment signature
- Handle the Razorpay webhook
- Issue and track refunds
- Keep the raw gateway payload for reconciliation

## Not its responsibility

- Order state transitions (`Orders` owns those - Payments raises events)
- Deciding to refund (`Orders` decides, `PaymentRefundRule` included; Payments executes)

## The rule that shapes this module

**Business rule 3: prepaid only, verified server-side.** A client-reported payment success
is never trusted. Two independent paths confirm a payment:

1. The **verify** call, when the client returns from the SDK
2. The **webhook**, which is authoritative

The webhook is not optional. Mobile clients die mid-payment far more often than browsers,
and without it those orders would sit unpaid despite the customer having been charged.

Both paths are **idempotent** - whichever arrives second must not double-process.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |

Integration detail: [razorpay.md](../../06-integrations/razorpay.md)
