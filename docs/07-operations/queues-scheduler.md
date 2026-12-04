# Queues and Scheduler

Both are **mandatory**, not optional infrastructure. `QUEUE_CONNECTION=database` is already
configured.

## Why queues

A notification must never block a checkout response. A customer paying should not wait on
an SMS gateway or FCM round trip.

Queued work: all notifications, large exports, image variant generation, webhook
processing, payment reconciliation.

## Why the scheduler

FLOREX is an **advance pre-booking** business. Customers book days or weeks ahead and
forget. The **day-before delivery reminder** is the single most valuable notification in
the system, and it is a scheduled job.

**If the scheduler is not running, reminders silently never send.** Nothing errors. The
only symptom is customers missing deliveries, which surfaces as complaints rather than as
a log entry.

## Scheduled jobs

| Job | Frequency | Purpose |
|---|---|---|
| `DispatchDueNotificationsAction` | every 5 min | Sends due reminders |
| `ReconcilePaymentsAction` | hourly | Catches payments stuck in `created` |
| `PruneAbandonedCartsAction` | daily | Removes expired carts |
| `PruneStaleDeviceTokensAction` | weekly | Removes dead FCM tokens |
| `RecalculateProductRatingsAction` | daily | Safety net for rating aggregates |

## Monitoring

The admin **scheduled notifications** screen doubles as a scheduler health check - a
growing pile of overdue rows with no `sent_at` means it has stopped.

`failed_jobs` should be watched. A failed notification on an order rejection is a support
call waiting to happen, because the customer was refunded without being told.

## Idempotency

Every queued notification carries an `idempotency_key` in `notification_logs`. A queue
retry must not send a second SMS. Webhook processing is likewise keyed on the Razorpay
`event_id`.

## Local

```
php artisan queue:work
php artisan schedule:work
```

## Production

- Queue worker under **supervisor** or systemd, auto-restarting, more than one process
- Scheduler via a single **cron** entry running `schedule:run` every minute
- Redis for queue and cache is a drop-in upgrade from the database driver
- Never run the scheduler on more than one host without locking, or every reminder sends
  twice
