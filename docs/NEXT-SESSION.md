# Start here - handover, updated 29-12-2026

**Both projects pushed to `main` on 29-12-2026 (points 11 to 28 and the app points A2 to A4); not deployed.** Work goes on
in the local branch `scope-dec-2026`; nothing waits to be pushed.
Details of each point (4 to 28) are in [STATUS.md](STATUS.md), section "Scope document work (24-12-2026)".

## Pending now (29-12-2026)

The scope document and all notes were read again on 29-12-2026 and compared with the code.

**A. Still to build**
1. [x] **Reports (15) and dashboard (18).** Finished and merged 29-12-2026.
2. [x] **App: minimum quantity and step (19).** Built and tested 29-12-2026.
3. [x] **App: low stock label (14) and new product details (19).** Built and tested 29-12-2026.
4. [x] **App: product questions, answers and report (22).** Built and tested 29-12-2026.
5. [ ] **App: push notifications (26).** Waits for the owner: yes for `firebase_core` and `firebase_messaging`, and the
   Firebase files.

**B. Test everything** (going on since 29-12-2026; the list is "To test after point 28" below)
- [x] Whole backend suite, again after the website, messages, admin, FAQ and app fixes: 1549 tests, 0 failed, 7 skipped. New tests for the scope points in `tests/Feature/Scope`.
- [x] Upgrade of a copy of the owner's local database on MariaDB: all 58 waiting migrations ran, no row lost.
- [x] Backup and restore on MariaDB: all 66 tables came back identical, also with a password holding `"`, `\` and `#`.
  Wrong password, wrong mysqldump path and a folder inside `public/` are refused with a clear message.
- [x] Things done at the same moment on MariaDB (orders, stock, slots, coupons, cancel, refund, reschedule, admin users).
  Found and fixed: a coupon's last use could be taken by several customers, and a database deadlock could fail an order.
- [x] Website in the browser, desktop and phone width (29-12-2026): points 19 to 25 and 27, a full order and every order status as the
  customer sees it. Fixed: no message where a price is hidden on the product page; cart and checkout lines kept the old price
  after a price change. Not covered: real Razorpay, real WhatsApp message, Google Analytics loading, a real phone.
- [x] FAQ answers on prices, account and order confirmation corrected (29-12-2026, owner's choice). Existing sites get them with
  `php artisan migrate`; an answer the owner edited is left alone.
- Website, owner to decide: the notice "Final stock and date availability are confirmed by FLOREX before order acceptance." at
  checkout, after an order and in the shop filters no longer fits D22; the PIN check jumps to the top of the page; "(variant 7)" in a message; plain 403 and 429 pages; tell the customer when a
  cart price changed; a pale band behind the breadcrumb on shop and category pages.
- [x] Admin panel in the browser, desktop and phone width (29-12-2026): points 11 to 23 and 26, all 8 roles, all 8 reports against known
  totals, every screen. Fixed: zeros were empty in XLSX and XLS exports; an exported settings sheet could not be imported back; the
  cursor went to the wrong field when an order popup reopened; `&amp;` in the delete question; the "show password" button on the
  sign-in page did nothing. Not covered: real Razorpay, email and WhatsApp; the print dialog; most popups at phone width.
- Admin, owner to decide: changing the times of a slot also changes them on its existing orders, without a warning; the cancel popup
  says stock is released, but from Processing on it is not; a product can be saved with price 0; closed days accept a past date;
  "Save and publish" with an empty answer says "Answer saved"; ticks on Deliveries are lost when Assign is refused; no delete icon on
  Pages and no Active switch in the menu links list; bare 429 page after 5 wrong sign-ins; small layout points at 1000 to 1500 px
  (date filters, dashboard money figure, refund table); a reviews section accepts text as review numbers.
- [x] App on the Android emulator against a local test server (29-12-2026), whole journey: intro, guest, sign-up, approval, shop,
  cart, checkout, test payment, every order status, failed delivery, review, cancel and refund, questions, reports, addresses,
  links, update prompt, sign out, account deletion. Fixed: the search box kept its text after Clear; "Sign out" sat under Android's
  navigation bar; checkout said "pieces" for a flower sold per bunch; an error in Shop when the category list is refused.
- [ ] App on a real phone, and iOS. The owner's phone holds a test build that works only with the test server: install a normal one.
- App, open fault: "Trouble signing in?" on Create account sits partly under Android's 3-button bar (`sign_in_screen.dart`, bottom padding).
- App, owner to decide: the WhatsApp message with the deletion code says "sign-in code"; "BUY NOW" shows the price of one unit whatever the
  quantity; Seasonal / Popular / Best selling labels are on the website's cards but not the app's; "Report" also shows on the customer's
  own words; a new sign-up from "Sign in to ask a question" lands on Account status; the keyboard reopens on return to Shop;
  the wording "Please enter your recipient name."
- [x] Messages, campaigns, queue worker, account deletion and monitoring on MariaDB (29-12-2026): points 23, 27 and 28. Fixed: an
  order placed while its account was being deleted went through; a worker killed during a campaign left customers without the
  message; errors in two pages counted as one; a health problem gave two emails. Not covered: real email, WhatsApp, push and
  Razorpay; the nightly backup started by the scheduler; changed template wording; consent screens in full.
- Known and small, not changed: an address saved in the same instant as the account deletion stays; a customer disabled while
  their campaign message waits still gets it.
- Never tested: a real WhatsApp code, a real Razorpay payment and refund, an iOS build.

**C. Owner to decide, one yes or no each**
- Admin screen to edit the message templates (scope 15). Not built.
- Tax invoice (scope 28, with the finance advisor). Not built; only the packing slip prints.
- Partial cancellation and partial refund (scope 12.3). Only full ones are built.
- Optional in the scope, not built: review photos, recently viewed, share, repeat order, newsletter, quantity pricing,
  delivery zones, delivery-person login, photo or OTP proof, PDF reports.
- Final values: stock method, slots, cut-off, delivery days, cancellation rules, who may review, policy texts.

**D. Owner to supply:** see "Owner to do" below (Razorpay keys, Firebase, Android key, Apple team id, Google ids, stock,
company address, staff alert address, backup folder).

**E. Go live:** see "Before going live" below, and [deployment.md](07-operations/deployment.md).
The short admin guide for staff training (scope deliverable 14) is [staff-guide.md](05-admin/staff-guide.md).

## Where the code is

| Project | Branch | State |
|---|---|---|
| `florexlaravel` | `scope-dec-2026`, pushed to `main` 29-12-2026 | Points 11 to 28 merged here. Full suite 29-12-2026: 1549 tests, 0 failed, 7 skipped |
| `customer_florex_app` | `scope-dec-2026`, pushed to `main` 29-12-2026 | Points 26, 27 and A2 to A4 merged and tested. Full suite 29-12-2026: 604 passed |
| `D:\claude-work\florex\app-server` | `app-server` | Merged. Kept as test backend for the app; database on the private MySQL (port 3411, files in `tmp-full-testing\mysql`) |
| `D:\claude-work\florex\keep` | - | Agent rules, scope document as text, test `.env`. Keep |

## Order of work (owner: "go for all points", **up to three agents at a time**, 25-12-2026)

**Owner, 25-12-2026: build points 11 to 28 first, without testing. Test everything together afterwards.**
While building: no test suite, no browser or phone test. Mark a built point `[~]` "built, not tested" in STATUS.md
and add what must be checked to "To test after point 28" below. A point becomes `[x]` only after it is tested.

1. ~~App login and approval (5, 6)~~ done 25-12-2026.
2. ~~Razorpay window in the app (4)~~ done 25-12-2026; the test with real keys is still to do.
3. ~~Bugs (7 to 10)~~ done 25-12-2026.
4. ~~Orders (12)~~ and ~~delivery staff (11)~~ built 25-12-2026, not tested.
5. ~~Admin users and roles (16)~~ and ~~change log (17)~~ built 25-12-2026, not tested.
6. ~~Payments screen (13)~~ and ~~stock history (14)~~ built 25-12-2026, not tested. What each role gets: `docs/05-admin/screens.md`, Roles.
7. ~~Products, booking, coupons (19 to 21)~~ built 28-12-2026, not tested, branch `products-booking-coupons`.
8. ~~Website questions (22), SEO (24), small items (25)~~ built 25-12-2026, not tested. ~~Messages (23)~~ built 28-12-2026, not tested.
9. Dashboard and reports (18, 15): half built 28-12-2026, see "Pending now", A1. Then the app points A2 to A4.
10. ~~App links, release setup, account deletion (26, 27)~~ built 28-12-2026, not tested; push waits for the owner. ~~Backups and monitoring (28)~~ built 28-12-2026, not tested.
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
    "Mark Completed", dispatched also "Change / Assign delivery person" and "Delivery failed");
    `DeliveryCalendarTest::test_the_orders_list_filters_by_delivery_date` (the `delivery` filter is now
    `delivery_from` / `delivery_to`). No new tests were written for point 12.

- **11, delivery staff** (run `php artisan migrate` first):
  - Staff: add, edit, switch, delete (refused once on an order), filters, sort, import and export in
    CSV, XLSX and XLS; same employee ID twice; bad mobile number.
  - Assign from the order page, the menu, and many ticked on Deliveries; reassign keeps the status; a
    switched-off or unavailable person is refused; the change shows who, from and to.
  - Deliveries: headings by date, slot and PIN, across pages too; six filters; sort; export; phone layout.
  - Delivered: popup asks for name and time everywhere; future time, time before the order and empty
    name refused; an old delivered order opens and says no proof was recorded.
  - Failed: try again the same day (slot count unchanged) and after the day (refused); reschedule to a
    full slot, closed day, today, a switched-off PIN and a good date; both slot counts right on the
    calendar; earlier attempts still listed. Cancel after a reschedule frees the new slot place.
  - Two admins at once on one order; two orders swapping slots at once (MySQL, not SQLite).
  - After a reschedule: reminder on the new day before, second "out for delivery" message sent.
  - Customer's page, API and app: new date and slot shown; no staff name, phone, reason or remarks.
    App: an order going back from dispatched to packed.
  - Out-of-date tests: `OrderLifecycleTest` (the one walking to delivered with `AdvanceOrderStatusAction`),
    `OrderListTest::test_an_order_can_be_walked_through_fulfilment` and
    `::test_an_illegal_jump_is_refused_rather_than_crashing`, `AppOrderFlowTest` (walks to delivered),
    `OrderActionMenuTest::test_all_orders_rows_have_a_view_link_and_only_the_actions_their_state_allows`.
    No new tests were written for point 11.

- **19 to 21, products, booking, coupons** (run `php artisan migrate`, `npm run build` and commit `public/build`):
  - After migrating: existing products, prices, coupons, dates and slots behave exactly as before.
  - Product form: every new field, bad values, old and new products; duplicate, archive, restore; sale schedule
    before, during and after; page address changed; export then import unchanged, and an old sheet without the columns.
  - Quantity (minimum 10, step 5): product page, option change, cart buttons, typed value, wishlist to cart, guest
    cart at sign-in, checkout after the rule changed, API; stock below the minimum reads Out of Stock.
  - Price filter: approved customer; as guest and as waiting customer it is hidden and `?min_price=` does nothing.
  - Search by category and colour name; labels on cards and product page; the three new homepage carousels.
  - Dates: cut-off before and after the time, weekday off, notice in hours, lead time, only / except dates, two
    products that share no date, one slot closed and opened. Each on product page, checkout, placement with an
    old page open, `/delivery/dates`, `/delivery/slots`, `/orders/quote` and admin reschedule.
  - Coupons: by product, category and customer group, minimum on covered products, 5% + 12% tax products mixed,
    not combined with offer prices, Draft on and off, banner coupon, sheet in and out. Cart, checkout and order
    totals must be equal.
  - Deleting a product or category that a coupon names is refused.
  - Out-of-date tests to look at: `TableImportTest` (product headings), `PromotionsAdminTest` (coupon headings),
    `ShownSettingsTest` (more delivery settings; a weekday switch not sent counts as off), any
    test that lists the units, the delivery settings, the homepage carousel modes or the product filters. No new
    tests were written for these points.

- **16, admin users and roles**:
  - Add, edit, switch, delete, filter, sort and export; same email twice; short or different passwords; the
    form comes back without the passwords after an error.
  - Each of the 8 roles: opens a page it may open after sign-in, sees only its own menu, gets a 403 on the rest.
  - Customer support can move a message along but not approve or disable a customer.
  - Delivery manager can assign and record deliveries but not cancel, confirm or refund.
  - Refused: changing your own role, switching off or deleting yourself, removing the last super admin,
    deleting somebody named on an order, note, delivery, refund, review, message or approval.
  - With a second browser signed in: switch that person off, change their role, change their password; try a
    page, a form and a table sort in the open window. Also with "Remember me". A customer signed in on the
    website in the same browser stays signed in.
  - Changing your own password keeps you signed in here and signs out your other browser.
  - Two super admins demoting each other at once (MySQL, not SQLite).
  - `florex:admin:create` still works, with a new role too.
  - Out-of-date tests: `AdminHomeTest` (its role list has 4 of the 8 roles),
    `NewOrdersDashboardTest::test_an_admin_disabled_after_signing_in_can_no_longer_act` (now sent to the sign-in
    page, not a 403). No new tests were written for point 16.

- **17, change log** (run `php artisan migrate` first):
  - One line each, with the right person, old and new value: price, MRP and stock on the product form; a new
    variant; a deleted product; a setting by form and by sheet; an admin user added, renamed, given a new role or
    password, switched off, deleted; a customer approved, suspended, disabled and enabled.
  - Nothing logged when a form is saved unchanged, when a sheet is refused, or when an order takes stock.
  - Mail password and WhatsApp API key show "Changed (value not kept)" on the screen, in the export and in the table.
  - Filters alone and together, a half-typed date, every sort ("By" too), export in CSV, XLSX and XLS; a long
    setting text; layout on a phone. Only a super admin can open it. `florex:admin:create` logs "Server command".
  - Product form saved while an order for the same flower is confirmed (MySQL, not SQLite); changing which
    variant is the default still works.
  - An admin who changed anything can no longer be deleted, only switched off.
  - Out-of-date test: `ActionColumnHeaderTest::test_every_table_ends_in_an_unexported_action_column` (the change log
    has no Action column on purpose). No new tests were written for point 17.

- **13, payments screen**:
  - List: every filter alone and together, search by order, name, phone and Razorpay ID, every sort, export in
    CSV, XLSX and XLS; a test payment is marked in the list, on its page and in the export; phone layout.
  - Refund: late payment on an expired and on a cancelled order, from the payment page and from the order menu;
    empty reason; reason shown to the customer; "By" and "Asked by" name the right person.
  - No refund offered for: an order still going, delivered, already refunded, refund pending, unpaid, old cash.
  - A failed refund can be asked again and then completes; the order ends as refunded.
  - Two people refunding one payment at once, and a refund while the webhook arrives (MySQL, not SQLite): one refund only.
  - Cancel a paid order as staff and as customer: one refund each, "Asked by" right.
  - Finance manager lands on a page it may open and sees Payments; Operations gets a 403 there but can still use
    "Refund late payment"; Content editor and Customer support see no payments.
  - With real test keys: one refund from this screen.
  - Tests to look at: `AdminHomeTest` and `AdminNavigationTest` (new menu item). No new tests were written for point 13.

- **14, stock** (run `php artisan migrate` in maintenance mode, then `npm run build`):
  - After migrating: no count changed, and each variant with stock has one "Opening stock" line.
  - Change stock: each of the 5 choices; empty fields; 0, minus and text as quantity; below reserved (refused);
    above 1,000,000 (refused). Figures, history, "By" and the change log line are right.
  - Order: place, pay, expire, cancel before and after confirmation: one line each with the order number, and the
    lines add up to the stock and reserved figures. An order with the same variant twice makes one line.
  - Product form: stock changed, unchanged, on a new variant, below reserved (refused beside the field); delete
    a never-ordered product; product sheet import changes no stock.
  - List: level, category and on-sale filters, search, every sort ("Available" too), export in CSV, XLSX and XLS; history
    filters and export; phone layout.
  - "Low stock" on the shop card, product page and each option; not shown when out of stock or plenty; no
    number anywhere; follows the alert level setting; API `stock_status` on list, search and detail.
  - Operations sees only Stock under Catalogue and cannot open Products; Finance gets a 403.
  - Two people changing one variant while an order for it is placed and confirmed (MySQL, not SQLite): no
    deadlock, right totals. Time to place an order is as before.
  - Out-of-date tests: `AdminNavigationTest::test_an_admin_sees_only_the_sections_their_role_can_reach` (Operations now
    has a Catalogue section with Stock), `ActionColumnHeaderTest::test_every_table_ends_in_an_unexported_action_column`
    (the history has no Action column on purpose). No new tests were written for point 14.

- **22, 24, 25, website** (run the 6 migrations `2026_12_25_140000` to `142100`, then `npm run build` and commit `public/build`):
  - 22: ask as a guest (sign in, return to the form), as an unapproved and an approved customer; answer, publish and
    turn down; a waiting question is not public on the website or API.
  - 22: report a review, question and answer; second report refused; own words and another product's id give 404; Take
    down on each kind (a review's rating is recalculated); Keep; one decision closes all reports of that item.
  - 22: Customer support opens Questions but not Reported content; other roles get a 403.
  - 22: `<script>` in a question, answer and report note shows as text on the shop and in admin.
  - 24: source of a product page as guest, unapproved and approved: no price in JSON-LD, meta or social tags; the
    `analytics-data` block has a price only for approved.
  - 24: /sitemap.xml and /robots.txt; inactive products, categories, offers and pages are missing; private pages have
    noindex; canonical on ?page=2 and on a filtered page.
  - 24: GA4 with a test ID: nothing from Google before Accept; each event once; no CSP errors; Decline removes the
    cookies; no search word, PIN or order number in the page address.
  - 25: Move to cart (approved, unapproved, out of stock, another customer's product id); social icons on mobile;
    category text on page 1 only; category sheet export and import; coupon banner with a live, expired and fully
    claimed coupon.
  - Out-of-date tests: `RouteSmokeTest` (add `sitemap`, `robots`, `product.question`, `product.report`),
    `CategoryAdminTest::test_the_form_asks_only_for_name_sort_order_image_and_live`,
    `ShownSettingsTest::test_each_screen_shows_its_named_settings_and_nothing_else`. Look at `TableImportTest`,
    `AdminNavigationTest`, `SettingsMenuTest`, `HeadersAndDevicesTest`, `ContentEndpointsTest`, `WishlistScopingTest`.
    No new tests were written for points 22, 24 and 25.

- **23, messages** (run the 3 migrations `2026_12_28_110000` to `110200` with a queue worker running; restart the worker
  after deploying; use test addresses and a test phone only):
  - Payment: success, failure (two failures give one message), late payment on an expired order; staff get one email for
    each paid order. The client return and the webhook together give one message each.
  - Mark Processing, quality check, packed: only the first tells the customer. Dispatched and delivered still do.
  - Refund from Payments: asked, issued, failed, asked again; cancel a paid order: no separate "refund started".
  - Cancel as customer (staff emailed) and as staff (not); ask to cancel, decline, ask again: two staff emails; two
    clicks at once make one request.
  - Question: publish without an answer (nothing), answer it later (one message), change the answer (nothing); staff email
    for a new question and one per reported item.
  - Break the mail settings, then pay, refund and cancel: everything is saved and only the message fails.
  - Existing templates: wording somebody changed is kept, the shipped payment wording is replaced, new rows added.
  - Consent: after migrating every switch is off, in the app too; Account Details saves each choice; sign-up box unticked,
    kept through the code screen and through "no account found"; an unticked box does not undo an earlier yes.
  - Unsubscribe: link from a real email on phone and desktop, signed out; changed number or signature gives 403; opening
    it alone changes nothing; one-click button of Gmail; address right behind https; not indexed.
  - Campaign: draft, edit, delete, send, two clicks at once; more than 50 customers; customer without email or app;
    unapproved, disabled and not-opted-in customers get nothing; unsubscribe while it is sending; stop the worker half way
    and "Send the rest": nobody twice. `<script>` in the text shows as text. Counts, filter, every sort, export, phone layout.
  - Tapping a campaign push opens the shop in the app. Manager can open Campaigns, other roles get a 403; an admin who sent one
    cannot be deleted.
  - Out-of-date tests: `NotificationPreferencesTest` (both switches now start off),
    `ChannelDeliveryTest::test_a_promotional_notification_reaches_a_customer_who_has_not_opted_out` (needs a yes),
    `RouteSmokeTest` (add `marketing.unsubscribe`). Look at `AdminNavigationTest`, `OrderEventNotificationsTest`,
    `ModuleAdminAlertsTest`, `NotificationTemplateSeeder` tests and tests that count mails or `notification_logs` rows
    after a payment, refund, cancellation or question. No new tests were written for point 23.
- **26, app extras** (run `php artisan migrate` first; app branch `app-push-release`):
  - Settings > Mobile app: 3 intro screens with and without pictures, switched off, empty titles; in the app shown
    once per phone, Skip, no connection on the first start.
  - Update prompt: below `APP_MIN_VERSION_*` (blocked), below `APP_LATEST_VERSION_*` (line on Home, Later), store
    address empty or not a store page (no button), up to date (nothing).
  - Links, on a phone: product, category, offers, shop, my order; app closed and open; as guest (sign in, then the
    order) and for another customer's order (not found); checkout, admin and `/delete-account` stay in the browser.
    `/.well-known/assetlinks.json` and `/apple-app-site-association`: 404 without the `.env` values, right with them.
  - Price filter: hidden for a guest and an unapproved customer; from only, to only, both, to below from
    (refused), Clear all; gone after signing out or suspension.
  - Policy links in the menu open the right pages.
- **27, account deletion and release**:
  - App and website: right, wrong, expired and too many codes; ask for another code before the wait is over; no
    connection; guest at `/delete-account` signs in and comes back.
  - Refused with an order under way, a payment waiting and a refund not finished; allowed with delivered, cancelled,
    expired and refunded orders. An order placed at the same moment (MySQL, not SQLite).
  - Afterwards in the database: every item in D-27a gone, orders and payments unchanged; admin order, payment,
    delivery, review and customer pages and exports still open.
  - Every phone and browser of the customer is signed out; the old account cannot sign in; the same number signs up as a
    new customer who needs approval and sees none of the old orders.
  - Admin: "Deleted" in the list, page and export, no approval or enable buttons; a posted form is refused.
  - Reviews and questions by "Deleted customer" on the website and in the API.
  - Staff signed in to admin in the same browser stay signed in after the website deletion.
  - Release build without `android/key.properties` stops with the reason; with it, `apksigner` shows the owner's key.
  - Out-of-date tests: `RouteSmokeTest` (add `delete-account`, `delete-account.start` and the two `app-links` routes).
    Look at `EveryWriteRouteIsReachableTest` (storefront), `ShownSettingsTest`, `SettingsMenuTest` (new Mobile app group),
    `CustomersAdminTest`, `CustomerApprovalTest`; in the app `router_bottom_nav_test.dart` and any test that starts the whole
    app (intro and update gate). No new tests were written for points 26 and 27.
- **28, backup and monitoring** (no migration; on a test database, with `MONITORING_ENABLED=true` and a test address):
  - `florex:backup:run` with the real mysqldump (set `MYSQLDUMP_PATH` on this PC), then `florex:backup:check --all`; load the
    file into an empty database and compare row counts; unpack the images. A password with `"`, `\`, `#` and a space.
  - Failures: wrong password, wrong mysqldump path, `BACKUP_PATH` in `public/`, folder not writable, disk full. One email each,
    earlier backups untouched, no half file or options file left, no password in the log.
  - On the server: nobody can open the folder in a browser; `ps` during a backup shows no password.
  - `florex:monitor:check --test-email` arrives. An error on a page: one email, page as fast as before; the same error again: none.
  - Wrong mail password: the page error is unchanged, one log line, no loop.
  - Stop the worker, then the scheduler: an email after about 20 minutes. `php artisan down` for 30 minutes and up: none.
  - Refund with Razorpay unreachable until out of tries: one email with the order; `queue:retry all` sends it once, and the
    daily email stops.
  - Worker by cron with `--stop-when-empty`: counts as running.
  - No new tests were written for point 28.

## Before going live

- Razorpay keys in `.env`, `RAZORPAY_ENABLED=true`, `RAZORPAY_BYPASS=false`, webhook URL set; one real payment and refund.
- Switch COD off on the live site and wait 30 minutes before deploying.
- Release the new app right after the server. The rest is in STATUS.md, "Before going live".

## Owner to check

- Back up the local `florex` database, then `php artisan migrate` and `php artisan optimize:clear` in `florexlaravel`.
- Place an order on the website: checkout says test mode, the order comes back paid. Bypass is on in the local `.env`.
- The category form has page title, description and text again (point 25); the owner had removed them on 18-12-2026.
- Website reviews show the customer's full name; questions and the app show first name and initial. Same for reviews?

## Owner to do

- Backups: set `BACKUP_PATH`, download the two newest files every week, keep the live `.env` in a password manager, and
  have one restore rehearsed (`docs/07-operations/backup-restore.md`). Say yes or no to an outside uptime checker.
- Fill in Settings > Contact: area, city, landmark, district, state and PIN code.
- Type the staff alert address in Settings > Alerts and reminders; until then no staff alerts are sent.
- Enter stock before going live: every variant copied from the local database has 0.
- Supply the Razorpay keys when available.
- App push: say yes to `firebase_core` and `firebase_messaging`, and make the Firebase project
  (`docs/06-integrations/firebase.md`).
- App release: make the Android upload key and `android/key.properties`, fill in the Apple team id (app `ARCHITECTURE.md`,
  Release signing), then `APP_LINK_*`, `APP_STORE_URL_*` and `APP_MIN/LATEST_VERSION_*` in the server's `.env`.
- Give the stores `https://<site>/delete-account` as the account deletion link.
- Google: measurement ID, Search Console and a sharing picture (`docs/06-integrations/google.md`).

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

- Test of the whole app on a real phone (done on the emulator 29-12-2026).
- The product page once ignored taps until reopened; no cause found in the code. Watch for it on the phone.
