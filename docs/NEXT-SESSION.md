# Start here - handover from 24-12-2026

Work resumed on 25-12-2026 (owner: go for the pending points). **Pushed to `main` on 25-12-2026 at the owner's request; not deployed.**
The full pending list (points 4 to 28) is in [STATUS.md](STATUS.md), section "Scope document work (24-12-2026)".

## Where the code is

| Project | Branch | State |
|---|---|---|
| `florexlaravel` | `scope-dec-2026`, pushed to `main` | WhatsApp login, customer approval, COD removed, Razorpay code with bypass, bugs 7 to 10 fixed. 1467 tests, 0 failed, 7 skipped |
| `customer_florex_app` | `scope-dec-2026`, pushed to `main` | COD removed, payment flow, WhatsApp login and approval, Razorpay window. 541 tests passed. |
| `.worktrees/laravel-bugs` | `test-all-pages` | Full page test of app and website, **paused** until points 11 to 28 are built; no results saved. Its `.env` uses `florex_qa` with bypass on |

## Order of work (owner: "go for all points", **one agent at a time**)

**Owner, 25-12-2026: build points 11 to 28 first, without testing. Test everything together afterwards.**
While building: no test suite, no browser or phone test. Mark a built point `[~]` "built, not tested" in STATUS.md
and add what must be checked to "To test after point 28" below. A point becomes `[x]` only after it is tested.

1. ~~App login and approval (5, 6)~~ done 25-12-2026.
2. ~~Razorpay window in the app (4)~~ done 25-12-2026; the test with real keys is still to do.
3. ~~Bugs (7 to 10)~~ done 25-12-2026.
4. ~~Orders (12)~~ built 25-12-2026, not tested. Next: delivery staff and assignment (11), which also adds
   the way out of "Delivery failed" (`OrderStatus::allowedTransitions()`; today only cancel).
5. Admin users and roles, change log (16, 17).
6. Payments screen (13), stock history (14).
7. Products, booking, coupons (19 to 21).
8. Website questions, messages, SEO, small items (22 to 25).
9. Dashboard and reports (18, 15).
10. App push, deep links, release setup (26, 27), backups and monitoring (28).
11. Then test everything: the list below, the full test suites, and every app and website page.

Each: own branch and worktree, code review, notes updated, merge locally. **Push only after the owner has checked and said yes.**

Defaults told to the owner, who has not objected: real stock count; delivery proof is receiver's name, time and
remarks; only buyers may review; hidden booking and order settings show in admin again.

Owner decided 25-12-2026: guests see the delivery charge in the PIN check.

## To test after point 28

- Every page of the website, admin panel and app (test started 25-12-2026, then paused).
- Full test suites of both projects; tests that the new points make out of date must be updated.
- Points 11 to 28: each adds its line here when it is built.
- **12, orders** (run `php artisan migrate` first):
  - Walk an order through every status, with and without Quality check and Delivery assigned; then
    Delivery failed, and cancel it. Check menu, badges, status filter and the customer's order page.
  - App: each new status shows the right step and label; a completed order can still be reviewed.
  - A customer can ask to cancel at Quality check and Delivery assigned; staff can approve or decline.
  - Internal note: add, empty, over 1000 characters; not on the customer's page, API or packing slip.
  - Packing slip: opens, prints on A4, shows no prices.
  - Filters: delivery from / to (typed and picked), slot, PIN, alone and together; export matches the list;
    the calendar's Orders link; layout on phone and desktop with six filters.
  - "By" in the order history: staff, customer, system and old rows.
  - The date picker still works on the delivery slot form (its shared field changed).
  - Out-of-date tests: `OrderActionMenuTest::test_all_orders_rows_have_a_view_link_and_only_the_actions_their_state_allows`
    and `::test_an_old_cod_order_opens_with_its_label_and_offers_no_cash_action` (delivered now offers
    "Mark Completed", dispatched also "Mark Delivery failed");
    `DeliveryCalendarTest::test_the_orders_list_filters_by_delivery_date` (the `delivery` filter is now
    `delivery_from` / `delivery_to`). No new tests were written for point 12.

## Before going live

- Razorpay keys in `.env`, `RAZORPAY_ENABLED=true`, `RAZORPAY_BYPASS=false`, webhook URL set; one real payment and refund.
- Switch COD off on the live site and wait 30 minutes before deploying.
- Release the new app right after the server. The rest is in STATUS.md, "Before going live".

## Owner to check

- Back up the local `florex` database, then `php artisan migrate` and `php artisan optimize:clear` in `florexlaravel`.
- Place an order on the website: checkout says test mode, the order comes back paid. Bypass is on in the local `.env`.

## Owner to do

- Fill in Settings > Contact: area, city, landmark, district, state and PIN code.
- Type the staff alert address in Settings > Alerts and reminders; until then no staff alerts are sent.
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
