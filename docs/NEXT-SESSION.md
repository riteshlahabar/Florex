# Start here - handover from 24-12-2026

Work stopped at the owner's request. No agent is running. **Nothing is pushed or deployed.**
The full pending list (points 4 to 28) is in [STATUS.md](STATUS.md), section "Scope document work (24-12-2026)".

## Where the code is

| Project | Branch | State |
|---|---|---|
| `florexlaravel` | `scope-dec-2026` (local only) | WhatsApp login, customer approval, COD removed, Razorpay code with bypass. 1437 tests, 0 failed |
| `customer_florex_app` | `scope-dec-2026` (local only) | COD removed, payment flow, Pay now. 430 tests passed. `main` is untouched |
| `.worktrees/app-login` | `whatsapp-login-approval` | **Unfinished and not committed**, see below. Do not delete |
| `.worktrees/laravel-bugs` | `fix-sort-alerts-settings` | Empty, nothing started. Its `.env` uses `florex_qa` with bypass on |

## Unfinished: app WhatsApp login and approval (points 5 and 6)

Stopped part-way on 24-12-2026: 55 changed and 5 new files in `.worktrees/app-login`. App code is written for
login, sign-up, profile, approval, hidden prices and the cart; its tests were about to be updated. Nothing in
it has been reviewed, analysed or tested. Next: review the changes, finish, update the tests,
`flutter analyze`, `flutter test`, commit, then merge.

## Order of work (owner: "go for all points", **one agent at a time**)

1. Finish the app login and approval (5, 6).
2. Razorpay window in the app (4). Owner agreed to the `razorpay_flutter` package.
3. Bugs: website sort, staff alert address, hidden settings, content editor, Menus link (7 to 10).
4. Orders (12), then delivery staff and assignment (11).
5. Admin users and roles, change log (16, 17).
6. Payments screen (13), stock history (14).
7. Products, booking, coupons (19 to 21).
8. Website questions, messages, SEO, small items (22 to 25).
9. Dashboard and reports (18, 15).
10. App push, deep links, release setup (26, 27), backups and monitoring (28).

Each: own branch and worktree, tests, review, merge locally. **Push only after the owner has checked and said yes.**

Defaults told to the owner, who has not objected: real stock count; delivery proof is receiver's name, time and
remarks; only buyers may review; hidden booking and order settings show in admin again.

## Before going live

- Razorpay keys in `.env`, `RAZORPAY_ENABLED=true`, `RAZORPAY_BYPASS=false`, webhook URL set; one real payment and refund.
- Switch COD off on the live site and wait 30 minutes before deploying.
- Release the new app right after the server. The rest is in STATUS.md, "Before going live".

## Owner to check

- Back up the local `florex` database, then `php artisan migrate` and `php artisan optimize:clear` in `florexlaravel`.
- Place an order on the website: checkout says test mode, the order comes back paid. Bypass is on in the local `.env`.

## Owner to do

- Fill in Settings > Contact: area, city, landmark, district, state and PIN code.
- Enter stock before going live: every variant copied from the local database has 0.
- Supply the Razorpay keys when available.

## Local test setup

- MySQL is XAMPP's, started by hand (it is not a Windows service):
  `C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --standalone`
- Use the disposable database `florex_qa`, not the owner's `florex`, which has not been
  migrated. In Git Bash: `export DB_DATABASE=florex_qa`, then
  `php artisan serve --no-reload --host=127.0.0.1 --port=8000`.
- Set the same variable for every artisan command, and check the connection name before writing.
- Test admin in `florex_qa`: `qa.admin@florex.test`. If its password file is gone, create another
  admin with `php artisan florex:admin:create`.
- Phone: `adb -s 279c970f reverse tcp:8000 tcp:8000`, then run the app with
  `--dart-define=FLOREX_API_BASE_URL=http://127.0.0.1:8000/api/v1`. Without this define the app
  uses the **live** server.

## Still open from 17-12-2026

- Phone test of the whole app (needs the new login first).
- The product page once ignored taps until reopened; no cause found in the code. Watch for it on the phone.
