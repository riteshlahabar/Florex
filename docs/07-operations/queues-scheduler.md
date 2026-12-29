# Queues and Scheduler

Both are **mandatory**, not optional infrastructure. `QUEUE_CONNECTION=database` is already
configured.

## Why queues

A notification must never block a checkout response. A customer paying should not wait on
an SMS gateway or FCM round trip.

Queued work: all notifications, large exports, image variant generation, webhook
processing, payment reconciliation.

A campaign queues itself 50 customers at a time, a minute apart, so it never holds up order messages
([actions.md](../02-modules/notifications/actions.md)).

## Why the scheduler

FLOREX is an **advance pre-booking** business. Customers book days or weeks ahead and
forget. The **day-before delivery reminder** is the single most valuable notification in
the system, and it is a scheduled job.

**If the scheduler is not running, reminders silently never send.** Nothing errors. The
only symptom is customers missing deliveries, which surfaces as complaints rather than as
a log entry.

## Scheduled jobs

| Job | Command | Frequency | Status |
|---|---|---|---|
| `DispatchDueNotificationsAction` | `florex:notifications:dispatch-due` | every 5 min | **live** |
| `ExpireUnpaidOrdersAction` | `florex:orders:expire-unpaid` | every minute | **live**; asks Razorpay about each order first |
| `ReconcilePaymentsAction` | `florex:payments:reconcile` | every 5 min; hourly with `--all` | **live**; does nothing without keys or in bypass |
| scheduler heartbeat | `florex:monitor:beat` | every minute | **live** |
| `CheckSystemHealthAction` | `florex:monitor:check` | every 5 min | **live**; emails staff ([monitoring.md](monitoring.md)) |
| `RunBackupAction` | `florex:backup:run` | 02:30 | **live** ([backup-restore.md](backup-restore.md)) |
| `PruneAbandonedCartsAction` | - | daily | pending |
| `PruneStaleDeviceTokensAction` | - | weekly | superseded, see below |
| `RecalculateProductRatingsAction` | - | daily | pending |

`PruneStaleDeviceTokensAction` is no longer needed as a scheduled sweep.
`FirebasePushSender` deletes tokens FCM reports unknown or invalid at the moment it is
told, which is both sooner and more accurate than a weekly guess at which tokens are dead.

### Where the schedule is registered

In `NotificationsServiceProvider`, via `callAfterResolving(Schedule::class, ...)` - **not**
in `bootstrap/app.php`. The schedule entry belongs with the module that owns the job, so
Phase 5 stays self-contained and removable, and two sessions editing different modules
never contend for the same file.

`withoutOverlapping()` is not optional on the dispatcher: a slow tick overlapping the next
one would dispatch the same due rows twice.

## Monitoring

A stopped scheduler or worker and every job out of tries are emailed to staff: [monitoring.md](monitoring.md).

The admin **scheduled notifications** screen doubles as a scheduler health check - a
growing pile of overdue rows with no `sent_at` means it has stopped.

`failed_jobs` should be watched. A failed notification on an order rejection is a support
call waiting to happen, because the customer was refunded without being told.

## Payment jobs

| Job | Tries | Out of tries |
|---|---|---|
| `SendRefundJob` | 5 over about 1.5 hours | refund stays pending and staff are emailed, daily until it is sent; `queue:retry` sends it, never twice |
| `ProcessWebhookEventJob` | 5 over about 20 minutes | event stays unprocessed; `queue:retry` runs it |

## Idempotency

Every queued notification carries an `idempotency_key` in `notification_logs`. A queue
retry must not send a second SMS. Webhook processing is likewise keyed on the Razorpay
`event_id`.

The key is `event | recipient | order | channel`, claimed **before** the job is queued and
enforced by a unique index, not by a read-then-write - two workers picking up the same
retry would both pass an `exists()` check.

One consequence worth knowing before you debug a `failed_jobs` entry that is not there: a
notification channel that fails is **logged as failed and the job completes**. It is not
retried, because the key is already claimed and a retry could never deliver anything. The
place to look for a notification that did not arrive is the `notification_logs` row and its
`error` column, not `failed_jobs`.

## Local

```
php artisan queue:work
php artisan schedule:work
```

To fire due reminders once, without waiting for a tick:

```
php artisan florex:notifications:dispatch-due
```

## Production

- Queue worker under **supervisor** or systemd, auto-restarting, more than one process
- On cPanel hosting, without supervisor, two cron entries, both every minute. `flock` keeps a second worker from starting:
  ```
  cd /home/<user>/<app> && php artisan schedule:run >> /dev/null 2>&1
  cd /home/<user>/<app> && flock -n storage/framework/worker.lock php artisan queue:work --stop-when-empty --max-time=300 >> /dev/null 2>&1
  ```
- Scheduler via a single **cron** entry running `schedule:run` every minute
- Redis for queue and cache is a drop-in upgrade from the database driver
- Never run the scheduler on more than one host without locking, or every reminder sends
  twice
