# SMS Integration

SMS is used for **order notifications only**. The sign-in code goes on WhatsApp, not here.

## Driver interface

`Florex\Notifications\Contracts\SmsDriver` with a single `send(string $phone, string
$message): SmsResult`.

Implementations are swappable, so the provider can be chosen late or changed without
touching the notification layer. A `LogSmsDriver` writes to `laravel.log` in local
development, so nothing is blocked while a provider is selected.

## Candidate providers

MSG91, Fast2SMS, Gupshup, Twilio. Not yet chosen - it does not block the build.

## Configuration

```
SMS_DRIVER=log
SMS_API_KEY=
SMS_SENDER_ID=
SMS_DLT_TEMPLATE_ID=
```

## DLT registration - a real blocker, and client paperwork

Transactional SMS in India requires **TRAI/DLT registration**: a registered entity, a
registered sender ID, and **pre-approved message templates**. Message content must match
the approved template or the provider rejects it.

This has a lead time measured in days to weeks, and it is paperwork on the client side, not
code.

**Sign-in codes go on WhatsApp**, so this does not block authentication. It blocks only order
notification SMS, which is why the SMS channel ships behind an interface and can be
switched on when registration clears.

## Template alignment

Each `notification_templates` row for the `sms` channel must correspond to a DLT-approved
template. The admin screen records the DLT template id alongside the body, and a mismatch
is a configuration error rather than a silent failure.

## Which events use SMS

Order placed, confirmed, rejected with refund, cancelled, refund processed, out for
delivery, and the **day-before delivery reminder** - the one that matters most in a
pre-booking business.

Channel choice per event is admin-configurable. See
[notifications/actions.md](../02-modules/notifications/actions.md).

## Cost note

SMS is billed per message. Transactional volume scales with orders, and the delivery
reminder doubles the per-order count. Worth a look before switching every event on.
