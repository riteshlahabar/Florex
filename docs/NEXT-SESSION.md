# Start here - handover from 17-12-2026

> **24-12-2026:** this handover is old. Current pending work is in [STATUS.md](STATUS.md), section
> "Scope document work (24-12-2026)". COD is being removed, so ignore the COD points below.

Work stopped for the day at the owner's request. **Nothing is committed, pushed or deployed**:
all of it is uncommitted in two working trees, `florexlaravel` and `customer_florex_app`.
Details of finished work are in [STATUS.md](STATUS.md), section 17-12-2026.

## Agents

| Work | State when stopped |
|---|---|
| Image uploads: `public/uploads`, under 2 MB, automatic reduction | Done |
| Add variants while creating a product; two-column product form | Done 18-12-2026. Add/Edit render 200 (also on every `florex_qa` product); Edit photos now two columns; tests added. Owner to check in the browser |
| Website font sizes and design; logo sizing | Done 18-12-2026: avatar `flex-shrink:0`; cart badge on the type scale (`--fs-xs`, 18px pill); branded 404 (storefront layout) and 500 (standalone, DB-safe), copy in new `errors` settings group (re-run `ContentSettingsSeeder` on the server to show the rows in admin); `design-source.md` type-scale section rewritten; 1024px checked, nothing broken; storefront tests 202/202; `npm run build` OK. Not yet checked by the owner |
| Admin lists: small search bar; one row up to two filters, two rows above that | Done (`admin/tables/shell.blade.php`) |
| Remaining amounts in rupees; refund wording | Done; needs a clean full test run |
| Remove sub-categories (categories one flat level; colour does the narrowing) | Done 18-12-2026, not committed. Migration `2026_12_18_130000_flatten_categories` moves the data - run it on `florex_qa` and check admin Categories, Products and the shop. App unaffected (`children` still sent, always empty) |
| App bugs from the phone test (11 items) | **Not started**: causes found, no code changed - see below |
| Server bugs from the phone test (3 items) | 2 of 3 done - see below |

## Order of work

1. Finish whatever the table above does not mark as done.
2. Run everything together: `php -d memory_limit=1G vendor/bin/phpunit`, then `flutter analyze`
   and `flutter test` in the app. Read the failed and error counts; all must be zero.
3. Run `npm run build` once if any CSS or JS changed after the last build.
4. Phone test (needs the owner to unlock the SM J610F and keep its screen on): install the
   latest app; check Cash on Delivery from checkout to success, both cancel dialogs, COD
   switched off, out-of-stock products, addresses in checkout, order placed and order details,
   sign-out, and the design of every screen.
5. Final browser pass over admin and website.
6. Update the docs, then tell the owner what to check.
7. **Push only after the owner has checked and said yes.**

## Server bugs left

- [x] A wrong sign-in code expired the correct one: `expires_at` rewrote itself on update. Fixed by
  `database/migrations/2026_12_17_210000_stop_timestamps_rewriting_themselves.php` (run on
  `florex_qa` only; needed on every other database).
- [x] The in-stock filter returned sold-out products.
- [x] `is_cancellable` is true for unpaid online orders that the server will not cancel. Fixed
  18-12-2026: one shared rule, `Orders\Support\CustomerCancellationRule`, used by
  `CancelOrderAction`, `OrderResource` and the website's order page.
- [x] The cart API sends no stock. Fixed 18-12-2026: each cart item has `is_in_stock` (no count).

## App bugs left (paths under `customer_florex_app/lib`)

1. [x] **High.** `is_in_stock` is never read (`product_card.dart`, `product.dart`). Show Out of Stock
   and disable buying on cards, details (per variant), wishlist, search, offers and cart. A missing
   value means in stock.
2. [x] A failed order shows its error far from the button: `checkout_screen.dart:111`.
3. [x] "Please enter your your name.": `florex_field.dart:101`.
4. [x] The CHANGE sheet fills the screen: `pincode_check_panel.dart`, Column needs `mainAxisSize.min`.
5. [x] The keyboard hides search results: `search_screen.dart`.
6. [x] Jumping to an invalid field hides its label: `florex_form.dart:77`.
7. [x] A server error stays after the field is corrected: `florex_field.dart:97`.
8. [x] Home: last category alone in its row (`home_category_grid.dart`), campaign text cut off
   (`home_config_section.dart`, `maxLines`).
9. [x] Third checkout step named differently: `step_indicator.dart:11`, `delivery_schedule_screen.dart:50`.
10. [x] Rating stars too small: `product_grid_card.dart:106`.
11. [ ] The product page once ignored taps until reopened; still no cause found in code (no
    IgnorePointer/AbsorbPointer/barrier; every busy flag is reset after its await). Watch for it on
    the phone.

App fixes done 18-12-2026 (not yet checked on the phone). App tests: analyze clean, 246 passed.

## Product form: what the owner asked for

Add one or more variants while adding the product, with one Save. All fields in two columns:
Name | SKU, Category | Short description, Tax rate | What's in it, Care instructions, Colour (full width), main desktop | main mobile
image, desktop | mobile gallery, Sort order | switches. Each variant has its own box in the
same two columns. One column on phones. Same layout on Edit product.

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

## Test state when stopped

All agents are stopped. Last full backend run, before the variants agent was stopped: 1116 tests,
1094 passed, 4 failed, 11 errors, 7 skipped; all 15 are admin product/variant tests.
18-12-2026: `tests/Feature/Admin` rerun after finishing the product form: 361 tests, 354 passed,
0 failed, 0 errors, 7 skipped. The full suite has not been rerun yet (cart API and order
cancellation were being changed in parallel).
