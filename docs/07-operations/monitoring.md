# Error Monitoring

Emails to the staff addresses in **Settings > Alerts and reminders**, on the mailbox in Settings > Mail. No
address means no email. On when `APP_ENV` is anything but `local` or `testing`; `MONITORING_ENABLED` overrides it.

| Email | When | Repeats at most |
|---|---|---|
| Error on the FLOREX server | an error nobody expected, on the site, API, admin or a command | same error: every 6 hours |
| A background job failed | a queued job is out of tries | same job and error: every 6 hours |
| Refund not sent: order FX... | the refund job is out of tries, or a refund has not reached Razorpay after 3 hours | each refund: daily until sent |
| Backup failed | a backup could not be made or read back | every 6 hours |
| No recent backup | the newest good one is older than 26 hours | daily |
| The scheduler has stopped | silent for 15 minutes, seen twice | every 6 hours |
| The queue worker has stopped | silent for 15 minutes, seen twice | every 6 hours |

- **No flood:** repeats are counted and the next email says how many. Errors and failed jobs together: 10 emails an hour.
- **Nothing private in it:** an error's type, its place in the code and the page's pattern. Never its message, which can
  hold customer data. The message is in `storage/logs`.
- **Sent directly, not through the queue,** because the queue may be what stopped. On the website it goes after the page.
- **An email that cannot be sent** is written to the log and nothing else; all alerts then wait 15 minutes. It never
  raises another alert.
- A scheduled command that ends badly is emailed once, by the command itself; the scheduler emails only one that was cut off.
- A job's failed attempt is not emailed, only the last one. Refused business rules, 404s and form errors never are.

## How a stopped process is noticed

The scheduler and the worker write down every minute that they run, in `storage/framework/cache`. The scheduler
checks the worker, backups and refunds every 5 minutes. A stopped scheduler is noticed by the website itself, after
a visitor's page, so with no visitors at all the email waits. Cron must run as the same user as the website.

## Check it

```
php artisan florex:monitor:check --test-email
php artisan florex:monitor:check
```

The first sends a test email. The second shows each check. Run both after the first deploy.

## What it cannot see

A server, database or mailbox that is completely down cannot send an email. Use a free outside checker (UptimeRobot
or similar) on the shop's home page, set to email the owner. Owner's choice, no code needed.

A service such as Sentry shows every error with its full detail in one screen. It needs a package, an account and
sending data to another company: only with the owner's yes.

## Code

`Notifications\Support\MonitoringHooks` (ties into Laravel), `SystemAlerts` (all wording and repeat times), `AlertThrottle`,
`SystemHealth`; `Notifications\Actions\SendSystemAlertAction`. A new alert is one method in `SystemAlerts`.
