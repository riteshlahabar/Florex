# Deployment

## Requirements

- PHP 8.3 or newer with the standard Laravel extensions
- MySQL 8
- Node 20 or newer for the asset build
- A **queue worker** under supervisor or systemd
- A **cron entry** for the scheduler
- HTTPS - required by Razorpay and by Firebase web auth

## Environment

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<domain>
APP_TIMEZONE=Asia/Kolkata
```

`APP_DEBUG=true` in production leaks stack traces, environment values and query contents.

## Build

```
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

## Processes that must run

| Process | How | If missing |
|---|---|---|
| Queue worker | supervisor, auto-restart, 2 or more processes | Notifications never send |
| Scheduler | one cron entry, `schedule:run` every minute | **Delivery reminders silently never send** |

Never run the scheduler on more than one host without locking, or every reminder sends
twice.

## Webhook registration

Register in the Razorpay dashboard:

```
https://<domain>/api/v1/webhooks/razorpay
```

Events: `payment.captured`, `payment.failed`, `refund.processed`.
The webhook secret must match `RAZORPAY_WEBHOOK_SECRET`.

## Firebase

- Authorised domains must include the production domain, or web OTP fails
- Service account JSON deployed to `storage/app/firebase/`, outside the web root, not in
  the repository
- Android SHA fingerprints registered for the release keystore, not just debug

## Going live checklist

- [ ] `RAZORPAY_MODE=live` with live keys
- [ ] Firebase test phone numbers **removed**
- [ ] DLT templates approved and `SMS_DRIVER` switched off `log`
- [ ] Real catalogue data loaded, prototype demo products removed
- [ ] Serviceable PIN codes loaded from the client list
- [ ] Delivery slots and capacities confirmed with operations
- [ ] `delivery.min_lead_days` and `max_advance_days` confirmed
- [ ] Mail configured - `MAIL_MAILER=log` is the current default
- [ ] Prototype demo copy reviewed and replaced where needed
- [ ] [security-checklist.md](security-checklist.md) completed

## Backups

Database daily, retained. Uploaded media backed up separately - the `media` table rows are
worthless without the files.

## Monitoring

`failed_jobs`, the admin scheduled-notifications screen as a scheduler heartbeat, and
payments stuck in `created` as a gateway heartbeat.
