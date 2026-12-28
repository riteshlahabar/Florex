# Backup and Restore

`php artisan florex:backup:run`, every night at 02:30 IST from the scheduler, and by hand before a deploy.

| Backup | File | Kept |
|---|---|---|
| Database, every table | `florex-database-<date>-<time>.sql.gz` | newest of the last 14 days and 8 weeks |
| Uploaded images (`public/uploads`) | `florex-files-<date>-<time>.zip` | newest of the last 3 days and 4 weeks |

- Each file is read back from start to end before it counts: checksum, finished, every table, every image.
  Only then does it get its real name, and only then are old ones deleted.
- Staff are emailed when a backup fails, and when the newest good one is older than 26 hours
  ([monitoring.md](monitoring.md)).
- **Not in the backup:** `.env` (with `APP_KEY`), the Firebase file and the code. See "Keep safe" below.
- The files hold customers' names, phones and addresses. Never email them or put them in a shared folder.

## Set up once on the server

1. Make a folder **outside** the website folder and put it in `.env`. A folder in `public/` or `public_html/` is refused.
   ```
   BACKUP_PATH=/home/<user>/florex-backups
   ```
   Without it `storage/app/backups` is used, which `git clean -fdx` would delete.
2. If mysqldump is not found, set `MYSQLDUMP_PATH` to its full path (`which mysqldump`, or `which mariadb-dump`).
3. `php artisan config:cache`, then `php artisan florex:backup:run` and `php artisan florex:backup:check`. Both must say good.
4. Check the hosting's disk limit: up to 7 copies of all images are kept.

The scheduler's cron must run. `proc_open` must be allowed for PHP on the command line, as for every scheduled task.

## A copy on the same server is not enough

If the server, the disk or the hosting account is lost, these backups go with it.

**Owner, every week:** cPanel > File Manager > `florex-backups` > download the newest `florex-database-...` and
the newest `florex-files-...` file to your own computer or a private Google Drive. Keep the last four.

The hosting company's own backup is a good extra, not a replacement. An automatic copy to cloud storage is
possible later; it needs an account and the owner's yes.

## Keep safe, apart from the backups

Keep in a password manager, and again after every change: the live `.env` file and
`storage/app/firebase/service-account.json`.

`APP_KEY` must be the one from the time of the backup. With another key the shop runs, but the saved mail
password and WhatsApp API key cannot be read (type them again in Settings) and customers must sign in again.

## Restore

Into a **new** database, so the old one stays as it is and you can go back.

1. Stop the shop: `php artisan down`. The queue worker and the scheduler rest too; Razorpay sends its messages again later.
2. If the old database still opens, save it as it is now: `php artisan florex:backup:run`. Copy the backup you are
   going to restore to another folder first, so it cannot be deleted as an old one.
3. Check the backup: `gzip -t florex-database-<...>.sql.gz` says nothing when it is good. For the newest one,
   `php artisan florex:backup:check` does more.
4. cPanel > MySQL Databases: make a new empty database, and add the existing user to it with all rights.
5. Load it (it asks for the password; do not type it in the command):
   ```
   gunzip -c florex-database-<...>.sql.gz | mysql --default-character-set=utf8mb4 -u <db user> -p <new database>
   ```
6. New server only: put back `.env` and the Firebase file, and install the code ([deployment.md](deployment.md)).
7. Set `DB_DATABASE=<new database>` in `.env`, then `php artisan config:cache` and `php artisan cache:clear`.
8. Images, only if they were lost: `unzip -o florex-files-<...>.zip -d public/`
9. Code newer than the backup: `php artisan migrate --force`.
10. Do "Orders and payments after the backup" below, **before** opening the shop.
11. `php artisan queue:restart`, `php artisan up`, then `php artisan florex:monitor:check`. Open the shop, an order and a
    product picture.

"unknown command" on the first line of step 5 comes from an older mysql program reading a newer MariaDB file:
use the `mysql` or `mariadb` program of the server that made the file.

## Orders and payments after the backup

Everything since the backup is missing from the database, but the customers and Razorpay still have it.

1. **Order numbers first.** The restored counter would give out numbers that customers already have, and Razorpay could
   mix their payments. Find the highest `FX` number in the Razorpay dashboard and the staff emails, add 100, and set:
   ```sql
   UPDATE order_number_sequence SET next_value = <that number, without FX>;
   ```
2. **Reminders that were sent already** must not go again:
   ```sql
   UPDATE scheduled_notifications SET cancelled_at = NOW() WHERE sent_at IS NULL AND cancelled_at IS NULL AND send_at < NOW();
   ```
3. **Orders in the backup that were paid later:** nothing to do. Open the shop, then
   `php artisan florex:payments:reconcile --all` asks Razorpay and records them.
4. **Orders missing from the backup:** Razorpay dashboard > Payments, from the time of the backup. Each order's receipt is
   our order number. Compare with the staff emails "payment received" and, if step 2 above saved it, the old database.
   Call each customer: refund in the Razorpay dashboard and let them order again, or have the developer copy the order
   from the old database. Never leave a paid order without one of the two.
5. **Refunds made after the backup:** Razorpay dashboard > Refunds. Those orders look paid again. Do not deliver them.
   Razorpay refuses to refund the same payment twice.
6. **Stock and slots:** correct the stock of what was sold since (Catalogue > Stock) and look at the delivery calendar.
7. Approvals, prices and settings changed since must be done again. An account deleted since is back: delete it again.
   A message that was waiting at the time of the backup may be sent a second time; a refund cannot.

## Rehearse it

Before going live, and every three months. It touches neither the live database nor the live site.

1. Make an empty database `<user>_rehearsal` in cPanel and load the newest backup into it (step 5 above).
2. Compare with the live database; small differences since the night are normal:
   ```
   mysql -u <db user> -p <user>_rehearsal -e "SELECT COUNT(*) orders, MAX(order_number) last FROM orders; SELECT COUNT(*) payments FROM payments; SELECT COUNT(*) users FROM users;"
   ```
3. Images: `unzip -tq florex-files-<...>.zip` must say no errors.
4. Write down the date and how long it took, then delete the rehearsal database: it holds real customers.

Never point the live site, a worker or a scheduler at the rehearsal database: it would send real messages.

| Date | Backup used | Time taken | By |
|---|---|---|---|
| not yet done | | | |
