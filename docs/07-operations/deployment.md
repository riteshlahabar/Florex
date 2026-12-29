# Deployment

## Requirements

- PHP 8.3 or newer with the standard Laravel extensions
- MySQL 8
- Node 20 or newer for the asset build
- A **queue worker** under supervisor or systemd
- A **cron entry** for the scheduler
- HTTPS - required by Razorpay

## Environment

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<domain>
APP_TIMEZONE=Asia/Kolkata
LOG_STACK=daily
BACKUP_PATH=/home/<user>/florex-backups
```

`LOG_STACK=daily` starts a new log every day and keeps 14; `single` grows until the disk is full.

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
| Queue worker | supervisor, auto-restart, 2 or more processes | Notifications never send, **Razorpay events are not processed and refunds never leave** |
| Scheduler | one cron entry, `schedule:run` every minute | **Delivery reminders silently never send**, unpaid orders keep their stock, missed payments are never found |

Keep `QUEUE_CONNECTION=database`. With `sync`, a refund Razorpay refuses shows staff an error page
although the order is cancelled, and nothing tries it again.

On cPanel hosting, which has no supervisor, a cron entry starts the worker; see
[queues-scheduler.md](queues-scheduler.md), Production.

Never run the scheduler on more than one host without locking, or every reminder sends
twice.

## Razorpay keys

```
RAZORPAY_ENABLED=true
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=
RAZORPAY_BYPASS=false
```

Until the keys arrive, a test server may run with `RAZORPAY_BYPASS=true` alone: every order is
confirmed and **no money is taken**. It must be `false` before real customers order. After any change
run `php artisan config:cache` and `php artisan queue:restart`.

The server must reach `https://api.razorpay.com` (outbound 443).

## Webhook registration

Register in the Razorpay dashboard, once in test mode and once in live mode:

```
https://<domain>/api/v1/webhooks/razorpay
```

Events: `payment.captured`, `payment.failed`, `refund.processed`, `refund.failed`.
The webhook secret must match `RAZORPAY_WEBHOOK_SECRET`.

## Mail

Sign-in depends on email, so this is a launch blocker, not a nice-to-have.

- Fill in **Settings > Mail** in the admin panel and press **Send a test email** - the
  credentials are database rows, not `.env`, so they do not travel with a deploy
- Use a mailbox on the shop's own domain with SPF and DKIM published; a code that lands
  in spam is a customer who cannot sign in
- Port 587 (TLS) or 465 (SSL) must be open outbound from the server
- `MAIL_MAILER` in `.env` stays as the fallback; leave it on `log` only if the panel is
  filled in

## Firebase

FCM push only - sign-in does not use Firebase (D4).

- Service account JSON deployed to `storage/app/firebase/`, outside the web root, not in
  the repository
- Android SHA fingerprints registered for the release keystore, not just debug

## Image uploads

Images are stored in `public/uploads/<module>/YYYY/MM/`; no `storage:link` is needed.

- The folder must be writable by the PHP user (`775`, owner or group = PHP user).
- `git pull` and `git reset --hard` leave uploads alone, because git ignores them.
  `git clean -fdx` deletes them - never run it on the server.
- Stored images are under 2 MB. The panel reduces larger photos in the browser
  (`public/admin/js/image-upload.js`), so PHP's defaults (2M / 8M) are enough.
- `public/.user.ini` raises the limits to `upload_max_filesize = 8M` and
  `post_max_size = 32M` under PHP-FPM, CGI and LiteSpeed. Optional headroom. Never put
  `php_value` in `.htaccess`; under PHP-FPM it is a server error.
- nginx's own default body limit is 1 MB: set `client_max_body_size 32m;`.
- Apache and LiteSpeed read `public/uploads/.htaccess`, which refuses everything but plain
  image names. nginx ignores it, and needs this before the PHP location:

```
location ^~ /uploads/ {
    location ~* ^/uploads/(?:[^/]+/)*[^/.]+\.(?:jpe?g|png|webp|gif)$ { }
    location ~ . { return 403; }
}
```

## Going live checklist

- [ ] `RAZORPAY_BYPASS=false`, live Razorpay keys (`rzp_live_`), `RAZORPAY_ENABLED=true`
- [ ] The live webhook registered with its own secret, and one real payment and refund tried end to end ([razorpay.md](../06-integrations/razorpay.md))
- [ ] `SESSION_SECURE_COOKIE=true` and `SESSION_ENCRYPT=true` (see security-checklist.md)
- [ ] `TRUSTED_PROXIES` set to the proxy addresses if PHP sits behind one; empty otherwise
- [ ] Settings > Mail filled in with real SMTP credentials and proved with the test email
- [ ] DLT templates approved and `SMS_DRIVER` switched off `log`
- [ ] Real catalogue data loaded, prototype demo products removed
- [ ] Serviceable PIN codes loaded from the client list
- [ ] Delivery slots and capacities confirmed with operations
- [ ] `delivery.min_lead_days` and `max_advance_days` confirmed
- [ ] Mail configured - `MAIL_MAILER=log` is the current default
- [ ] Prototype demo copy reviewed and replaced where needed
- [ ] `https://<domain>/robots.txt` shows the Sitemap line, and the sitemap is in Search Console ([google.md](../06-integrations/google.md))
- [ ] `BACKUP_PATH` set outside the website folder, `florex:backup:run` and `florex:backup:check` good, one restore rehearsed ([backup-restore.md](backup-restore.md))
- [ ] The owner has the first weekly copy, and the live `.env` in a password manager
- [ ] `florex:monitor:check --test-email` arrived and `florex:monitor:check` shows no problem ([monitoring.md](monitoring.md))
- [ ] [security-checklist.md](security-checklist.md) completed

## Backups

Database and uploaded images every night, checked: [backup-restore.md](backup-restore.md). Run
`php artisan florex:backup:run` before every deploy that has a migration.

## Monitoring

Staff are emailed about errors, failed jobs, backups and stopped processes: [monitoring.md](monitoring.md).

To look by hand: `failed_jobs` (a refund or Razorpay event out of tries lands there; `php artisan queue:retry all` runs
it again safely), the admin scheduled-notifications screen as a scheduler heartbeat, and
payments stuck in `created` as a gateway heartbeat.
