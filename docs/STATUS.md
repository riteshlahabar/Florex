# FLOREX — Pending / Completed

Single source of truth for progress. **Update this file whenever a task changes state.**

Legend: `[ ]` pending · `[~]` in progress · `[x]` completed · `[!]` blocked

Last updated: **24-12-2026**

---

## Summary

| Phase | Scope | Progress |
|---|---|---|
| 0 | Groundwork | `[x]` completed |
| 1 | Schema + domain Actions | `[x]` completed — suite green, 871 tests across all phases |
| 2 | API v1 | `[~]` 56 endpoints live — auth is now an emailed one-time code (D4 revised 08-12-2026); only Razorpay left, blocked on client keys |
| 3 | Storefront Blade | `[~]` every page on the FLOREX prototype markup; 4 of 6 Livewire components live; ordering waits on Razorpay |
| 4 | Cuba admin | `[x]` every screen live with import/export; **all 59 screens converted to full Cuba markup** + rich dashboard (08-12-2026) |
| 5 | Notifications | `[~]` all four channels, 7 API endpoints and the day-before reminder live; **5 of 6 admin alerts wired** (08-12-2026), only `payment.received` left, blocked on Razorpay |

---

## Phase 0 — Groundwork

- [x] Survey `FLOREX.zip` prototype (23 pages, CSS/JS/images)
- [x] Survey `Cuba design` admin template (4,061 files, Blade + Bootstrap 5 + SCSS)
- [x] Lock all project decisions with the client
- [x] Write `CLAUDE.md` project rules
- [x] Create `docs/` structure, index and this tracker
- [x] Install Laravel Boost (`composer require laravel/boost --dev`, `boost:install`)
- [x] Merge Boost-generated guidelines into `CLAUDE.md` without losing project rules
- [x] Switch `.env` to MySQL and create the `florex` database
- [x] `npm install`
- [x] Create `app/Modules/` skeleton with one ServiceProvider per module
- [x] Register module PSR-4 namespaces in `composer.json`
- [x] Money helper + cast (integer paise)
- [x] Timezone `Asia/Kolkata` and `dd-mm-yyyy` date formatters

Groundwork delivered:

- `app/Support/Modules/ModuleServiceProvider.php` — base provider; each module's
  provider declares `$module` and inherits migration loading from its own folder.
- `app/Support/Money.php` + `app/Support/Casts/MoneyCast.php` — integer paise value
  object, Indian digit grouping, `['paise' => int, 'display' => string]` for the API.
- `app/Support/Dates.php` — `dd-mm-yyyy` / `dd-mm-yyyy HH:mm` formats, IST conversion,
  IST `today()` and a `dd-mm-yyyy` parser.
- Database: MySQL (MariaDB 10.4 via XAMPP), `florex`, `utf8mb4_unicode_ci`. Connection
  timezone `+05:30`, matching `app.timezone` — so datetimes are stored as **IST wall
  clock**, not UTC. See the timezone note in `00-overview/conventions.md`: the earlier
  claim here that columns "are stored UTC" was wrong and caused a real bug.
- 12 unit tests cover Money and Dates.

## Phase 1 — Schema + domain Actions

- [x] Customers — users (email-keyed, no password), sign-in codes, addresses, device tokens
- [x] Catalog — categories, colours, products, variants, images, reviews
- [x] Delivery — serviceable PIN codes, slots, capacity counters, blackout dates
- [x] Cart — carts, cart items with price snapshots
- [x] Orders — orders, items, status history
- [x] Payments — payments, refunds
- [x] Offers — coupons, redemptions, offer collections
- [x] Content — settings, pages, FAQs, banners, home sections, menus, media
- [x] Notifications — templates, in-app notifications
- [x] Core Actions: `CheckServiceabilityAction`, `AvailableSlotsAction`,
      `ReserveSlotAction`, `PlaceOrderAction`, `ConfirmOrderAction`,
      `RejectOrderAction`, `ApplyCouponAction`
- [x] Repositories per module
- [x] Seeders loading the prototype's exact copy, images and products
- [x] Model factories for every model the tests build
- [x] Feature tests proving all five business rules

Phase 1 delivered:

- **39 module migrations** plus the four framework ones, all run (`migrate:status` shows
  43 Ran). **37 models**, **69 Actions**, **31 repositories**, **11 factories** and
  **9 seeders** — the seeders verified idempotent, as re-running `db:seed` changes no row
  counts.
- **360 tests, 979 assertions, green** (including the phase 2 session API tests). Phase 1
  coverage is organised by
  business rule:
  `tests/Feature/Delivery/DeliveryWindowTest` (rule 1), `ServiceabilityTest` (rule 2),
  `SlotCapacityTest` (rule 4), `Orders/PlaceOrderTest` (all five at the point of
  placement), `Orders/OrderLifecycleTest` (rules 3 and 5), plus `Offers/CouponTest`,
  `Cart/CartTest`, `Catalog/ProductListingTest`, `Content/ContentReadsTest`,
  `Customers/FindOrCreateUserTest` and `Customers/DeviceTokenTest`.
  `tests/Feature/DomainTestCase` holds the shared
  scaffolding; it deliberately does **not** run the seeders, so a changed seed value can
  never quietly change what a test proves.
- Catalog read layer: `ProductSort` enum, `ProductFilters` + `ProductDetailData` DTOs,
  the `FiltersSellable` concern holding the one definition of "sellable", and
  `Product`/`Category`/`Colour`/`Review` repositories. One listing query backs `/shop`,
  `/category/{slug}` and `/search`; price sorting resolves in SQL so pagination is
  correct.
- Content read layer: `Menu`/`HomeSection`/`Page`/`Banner` repositories and their
  Actions, each cached under its own key with an explicit `forget()` — except banners,
  which respect `starts_at`/`ends_at` against the clock and so are never cached.

### Bugs found and fixed while closing the phase

1. **Lifecycle timestamps were silently dropped.** `OrderRepository::update()` used
   `$order->update()`, which respects `$fillable` — and `confirmed_at`, `rejected_at`,
   `rejection_reason`, `cancelled_at`, `delivered_at`, `confirmed_by` and `rejected_by`
   are all deliberately *not* fillable. Every confirm, reject and cancel changed the
   status and threw the rest away, so the rejection reason the customer is told was never
   stored. It now `forceFill`s, which is safe because Actions only ever pass it explicit
   server-built arrays — documented on the method.
2. **`UserFactory` was broken.** It still referenced `App\Models\User` with
   `password`, `email_verified_at` and `remember_token` columns that the FLOREX
   users table does not have. Rewritten as
   `Florex\Customers\Database\Factories\UserFactory`.
3. **Module namespaces would not resolve on Linux.** Folders were
   `app/Modules/<M>/database/{migrations,seeders,factories}` while the namespaces were
   already `Florex\<M>\Database\Seeders\…`. PSR-4 is case-sensitive on the filesystem, so
   this worked on Windows and would have broken on the first Linux deploy. Renamed to
   `Database/{Migrations,Seeders,Factories}`.
4. **A new customer serialised as `is_active: null`.** `UserRepository::create()` returned
   the unrefreshed model, so the database default was not hydrated — a first-time
   customer came back null where a returning one came back `true`. It now refreshes.
5. **Placement could charge a price the customer never agreed to.** `RepriceCartAction`
   correctly distrusts the cart snapshot, but nothing compared the recomputed total
   against what the customer actually saw, so a price that moved between the quote and
   the pay button was charged silently — a rule 3 problem. Added
   `Orders\Exceptions\PriceChangedException` (code `PRICE_CHANGED`, carrying both
   totals) and `?int $expectedTotalPaise` on `PlaceOrderData`; `PlaceOrderAction` now
   throws inside the transaction, before the write, so the slot reservation rolls back
   with it. *Credit: raised by the phase 2 session.*

Added on request from the phase 2 session, because the FCM token arrives in the URL:
`DeviceTokenRepository::deleteForUser($token, $userId)` scoped on **both** columns, so a
customer cannot deregister anyone else's device — an IDOR on a route that carries no id.
Plus `deleteAllForUser($userId)` for disabling an account, and
`Customers\Actions\DeregisterDeviceTokenAction::handle($userId, $token): bool` so the API
controller delegates to an Action rather than reaching into a repository. All covered.

Also added, after the phase 2 session pushed back on it:
**`Content\Actions\ResolveHomeSectionsAction`** and `Content\Data\ResolvedHomeSection`.
Phase 1 originally left `GetHomeSectionsAction` returning raw `config` JSON for each
consumer to resolve — which would have had the API and the Blade storefront each
resolving the five `product_carousel` modes separately, the exact "web and app disagree"
divergence the Action layer exists to prevent. Resolution now happens once: hero sliders
to live banners in the admin's order, category grids to the menu tree, carousels through
`ProductRepository::byIds/byCategory/featured/newest/offerProducts`, testimonials to
top-rated approved reviews. Unknown selection modes fall back to featured and `limit` is
clamped to 1–24, so a bad admin config cannot blank the homepage or pull the whole
catalogue. 16 tests. *Credit: raised by the phase 2 session.*

Laravel's two scaffold tests (`tests/Feature/ExampleTest`, `tests/Unit/ExampleTest`) were
deleted — one asserted `/` returns 200, which is phase 3's route to own, and the other
asserted `true` is `true`.

### Phase 1 follow-up — the cache serialization bug

6. **Every cached repository read returned 200 cold and 500 warm.** Laravel 13 ships
   `cache.serializable_classes => false`, so a serializing driver unserializes with
   `allowed_classes: false` and a cached Eloquent model comes back as
   `__PHP_Incomplete_Class`. The write succeeds, so it only fails on the **second**
   request. Eight repositories were affected — colours, the category menu tree, home
   sections, menus, pages, FAQs, **delivery slots and serviceable PIN codes**. The last
   two are the worst: `SlotRepository::active()` feeds `AvailableSlotsAction`, so the
   checkout slot picker broke on the second request.

   Fixed by caching **primitive attribute rows** and rehydrating —
   `App\Support\Cache\ModelCache`. Widening the flag was rejected: it closes a
   gadget-chain attack surface, and an allow-list would need every newly cached model
   added or production breaks again. Full write-up in
   [`01-architecture/caching.md`](01-architecture/caching.md).

   **Why 177 tests missed it:** `phpunit.xml` sets `CACHE_STORE=array`, and `ArrayStore`
   holds values by reference without serializing, so no test against the default store
   could fail this way. `DomainTestCase::withSerializingCache()` now switches to
   production's configuration and `tests/Feature/CachedReadsSurviveTheCacheTest`
   exercises all nine cached reads twice through it — verified to fail against the old
   implementation with the exact production error before being accepted.
   *Credit: found and diagnosed by the phase 3 session.*

Also added for the phase 3 session: `Offers\Repositories\OfferRepository` with
`ListOffersAction` and `GetOfferAction` (+ `Offers\Data\OfferWithProducts`), resolving an
offer's `selection_config` in one place like home sections; and
`ReviewRepository::byIds()` (read by `ResolveHomeSectionsAction`), so the testimonials section's
`config.review_ids` contract is actually honoured instead of silently falling back to
rating order. Offers are not cached — they carry a live window.

### Phase 1 follow-up — the offers config-key mismatch

7. **Every seeded offer resolved to zero products.** `OffersSeeder` wrote
   `selection_config` as `category_ids` (plural, array) while `GetOfferAction` read
   `category_id` (singular, scalar), so the key was never found and the whole Offers page
   rendered its empty state on seeded data. The codebase had both conventions: home
   sections' `category_grid` and offers used the plural form, `product_carousel` used the
   singular one, and the offers resolver copied the singular.

   Settled on **`category_ids` as canonical**, read through one shared
   `Catalog\Data\CategorySelection::fromConfig()` that both resolvers now call and that
   still accepts the legacy singular key, so a config saved before this was settled cannot
   silently empty a section. Added `ProductRepository::byCategories()` so a selection
   covering several categories expands to all of them rather than only the first.

   **Why the tests missed it:** they asserted the Action returned a non-null
   `OfferWithProducts` — which it did, with zero products. A config-key mismatch produces
   an *empty* result, not an error. `tests/Feature/SeededContentResolvesTest` now runs the
   real seeders and asserts the resolvers return **non-empty** results; verified to fail
   against the old singular-key implementation before being accepted.
   *Credit: found by the phase 3 session.*

Also added for the phase 2 and 3 sessions, both replacing duplicated logic:
`Catalog\Actions\FindCategoryAction` (slug to Category — the last place a controller was
reaching past an Action), and `Catalog\Actions\GetDisplayPriceAction` +
`Catalog\Data\DisplayPrice` — the display-variant rule (the default active variant, else
the cheapest active one) with the derived discount percentage, which the storefront and
the API each had their own implementation of. Two implementations that agree is the state
that rots quietly; there is now one, and it works off eager-loaded variants so a product
grid issues no query per card.

### Phase 1 follow-up — a 404 in the seeded navigation

8. **`/categories` 404'd on a fresh install.** `ContentMenusSeeder` linked a "Categories"
   item in both the header and `footer_explore` to `/categories` — a page that was never
   specced, that the prototype did not have, and that no route serves. It fell through
   the `/{slug}` CMS catch-all, found no `categories` row in `pages`, and 404'd. A fresh
   install shipped a dead link in its main nav, which cuts against "renders identical to
   `FLOREX.zip`".

   Fixed in the seeder — both items now point at `/shop`, which is where the prototype's
   category tiles went. Adding a `/categories` route instead would have invented a page
   nobody asked for. *Credit: found by the phase 3 session.*

   `tests/Feature/SeededMenusHaveNoDeadLinksTest` now **requests** every seeded menu URL
   and asserts none 404s, plus that every menu location has a name and items.

   **A note on how that guard was written**, because the first version was wrong: it
   matched URLs against the route table instead of requesting them, and it *passed* with
   the dead link in place — `/categories` matches the `/{slug}` catch-all perfectly well
   and only 404s at runtime. Caught by breaking the seeder on purpose and watching the
   test stay green. Requesting the URL (a 302 to login counts as alive) is the version
   that actually fails.

Also added for the phase 3 session's footer, whose three column headings are
admin-editable menu names: `MenuRepository::findByLocation()` and
`Content\Actions\GetMenuWithItemsAction::handle(MenuLocation): ?MenuWithItems`, returning
the name and the items together so the headings are not hardcoded in Blade. The menu
record is cached under its own key, so renaming a menu does not invalidate its items;
`forget()` clears both.

### Phase 1 follow-up — an N+1 on the product page

9. **`ProductRepository::relatedFor()` had two branches that eager-loaded different
   things.** The curated branch queried the `related_products` pivot by hand and loaded
   only `images`, *unordered*; the fallback branch went through `visible()` and got
   `category`, ordered `images` and active ordered `variants`. Consequences, measured on
   seeded data: **8 extra queries per product-detail view** (2 per related card), a
   related card able to show a different photo than the same product's card in the shop
   grid, and the same product rendering differently depending on which branch produced
   it — so the defect was invisible for any product whose related block happened to be
   filled by the fallback.

   Fixed by extracting the card eager-load set into one private
   `cardEagerLoads()` that `visible()` and the curated pivot query both use. The pivot
   query stays hand-rolled for `related_products.sort_order`; it just can no longer load
   a different set. 8 queries → 0, images ordered.

   `tests/Feature/Catalog/RelatedProductsTest` holds both branches at zero extra queries
   and asserts both present the admin's primary image first. Verified failing against the
   old implementation at exactly the 8 queries that were measured.
   *Credit: found by the phase 3 session, while auditing for something unrelated.*

   Splitting `cardEagerLoads()` out pushed `ProductRepository` to 315 lines, over the
   300-line limit, so the four filter methods moved to
   `Repositories\Concerns\AppliesProductFilters` — a real split, since deciding how a
   customer's filters narrow a set is a different job from deciding what a visible
   product is and how to load one. Repository back to 247 lines.

Also added, pre-empting the phase 2 session's cart/wishlist/address work: they said those
endpoints needed no new Actions, but `GET /addresses` and promoting a default address had
none, so both would have had to reach into `AddressRepository` — the rule they had just
finished holding everywhere else. `Customers\Actions\ListAddressesAction::handle(int $userId)`
and `SetDefaultAddressAction::handle(int $addressId, int $userId): Address`, the latter
ownership-checked and clearing the flag across the customer's other addresses in one
transaction. `tests/Feature/Customers/AddressBookTest` covers both, including that a
failed cross-customer promotion leaves the victim's default untouched.

### Known gaps, deliberately left

- `notification_templates` is empty — seeded in phase 5 with the templates.
- No `ProductRepository::searchSuggestions` — the header search box falls back to a full
  search page, so a typeahead query would be speculative.
- Catalog and Content have **read**-side Actions only. The admin write side
  (`CreateProductAction`, `ModerateReviewAction`, the content write Actions and their
  cache invalidation) is phase 4; every cached repository already exposes a `forget()`
  for it to call.

## Phase 2 — API v1

- [x] Response envelope + stable error codes
- [x] `POST /api/v1/auth/otp/send` + `/auth/otp/verify` — FLOREX emails a one-time code,
      which is exchanged for a Sanctum token. Replaced `POST /auth/firebase` when D4 was
      revised on 08-12-2026; Firebase is FCM push only now
- [x] Token refresh + revocation
- [x] Catalog endpoints (categories, colours, products, filters, detail, related, search)
- [x] Delivery endpoints (PIN check, available dates, available slots)
- [x] Cart + wishlist endpoints (guest cart via `X-Cart-Token`, merge on sign-in)
- [x] Address endpoints (list, create, update, delete, set default)
- [x] Order endpoints (quote, place, list, track, cancel)
- [!] Razorpay endpoints (create, verify, webhook) — **blocked**: waiting on client API keys
- [x] Notification-centre endpoints — all seven live, **built by the phase 5 session**,
      which owns that module. They were blocked here because Notifications had migrations
      and models but no Actions to delegate to; phase 5 built both and the endpoints with
      them. Verified: `route:list --path=api/v1/notifications` shows 7, and the API
      surface is now 56 routes.
- [x] Review endpoints (list, submit — lands pending for moderation)
- [x] Content endpoints (home sections, banners, pages, FAQs, settings, bootstrap, contact)
- [x] FCM device-token registration
- [x] App-version gate
- [x] API Resources for every response

56 endpoints live (7 of them the phase 5 notification centre). 146 feature tests under
`tests/Feature/Api/`; full suite green.
**Razorpay is the only group left**, and it is blocked on the client's keys. Everything
else in `03-api/endpoints.md` is built and tested.

Delivered:

- `laravel/sanctum` and `kreait/firebase-php` installed; `api/v1` prefix applied in
  `bootstrap/app.php`, routes split per module under `routes/api/v1/`.
- `app/Support/Api/` — `ApiResponse` (the only place the envelope is built),
  `ErrorCode` (every stable code in one file), `ApiExceptionRenderer` (registered
  once, so no controller needs a try/catch) and `RateLimits`.
- Auth: Firebase ID token verified against Google's keys with the audience asserted a
  second time against the configured project id; phone read **only** from verified
  claims. Tokens carry an expiry, rotate on refresh, and logout revokes just the
  calling device's token and deregisters its FCM token.
- Delivery: PIN check, available dates and live slot capacity. An unserviceable PIN is
  a `200` with `is_serviceable: false`, not an error — the refusal becomes
  `PIN_NOT_SERVICEABLE` only at placement.
- Catalog: one Action and one `ProductFilters` object back the shop, a category and
  search, so the three can never disagree about what `price-low` means. `sort` is
  validated strictly (422 on an unknown value) rather than silently falling back, so
  an app bug surfaces instead of returning a differently ordered page.
- Pricing: the API computes **no** price or percentage of its own. Card, product page and
  variant row all read `Catalog\Actions\GetDisplayPriceAction` / `Data\DisplayPrice`, the
  same implementation the storefront's `x-product.price` takes its numbers from. This
  replaced a Resource-level trait that had its own copy of the rule — the two agreed on
  the formula but **not** on the rounding (the API rounded, the storefront floored) or on
  which variant to quote when the default was inactive. Tests now pin the floored figure
  (59900 → 49900 is 16%, never 17%) and the inactive-default case, plus a query-count
  guard proving a 6-product grid does not issue a query per card.
- Content: `GET /content/home` returns typed sections with their rows already resolved
  by Content, the same Action the Blade storefront uses. `GET /content/bootstrap`
  answers a cold start in one round trip (settings, header menu, categories, version
  gate).
- Devices: register upserts on the token, so a handset that changed hands stops
  delivering the previous customer's updates. Deregistration is scoped to the caller
  and answers 404 — with an identical message whether the token was someone else's or
  never existed, so it cannot be used to probe for other people's device tokens.

### Cross-cutting bug fixed: every cached read failed on a warm cache

Reported by the Phase 3 session, verified here against the real MySQL database, fixed in
`config/cache.php` (config is this phase's lane).

Laravel 13 ships `cache.serializable_classes => false`, so the database store called
`unserialize($value, ['allowed_classes' => false])`. FLOREX caches Eloquent collections,
so **the first request to any cached endpoint returned 200 and the second returned 500** —
the value came back as `__PHP_Incomplete_Class` and the repository's return type rejected
it. It hit `/`, `/shop`, `/faq`, `/about` and the API's `/colours`, `/categories` and
`/content/*` alike.

It also hit `/delivery/dates` and `/delivery/slots`, which read `SlotRepository::active()`.

**Two fixes were written, and the better one won.** This session first added an explicit
allow-list of the cached classes to `config/cache.php` — which worked, and which the
Phase 1 session then correctly argued against: an allow-list hands back part of the
gadget-chain surface the flag exists to close, and it fails *silently in production* the
first time someone caches a class without listing it. The Phase 1 session's
`App\Support\Cache\ModelCache` caches raw attribute rows and rehydrates instead, so
nothing object-shaped reaches the cache and no list is needed. **The allow-list has been
reverted and `serializable_classes` is back to `false`.** Write-up in
[`01-architecture/caching.md`](01-architecture/caching.md).

The reason no suite caught it — two blind spots, both worth knowing before writing a cache
test:

1. `phpunit.xml` sets `CACHE_STORE=array`, and the array store is built with
   `serialize => false`, so under test nothing is ever serialized.
2. The database store **on sqlite degrades an unserializable payload to a cache miss**
   instead of returning the broken value. A read-twice test therefore passes whether or
   not the bug is present. One was written here, checked against the broken config, found
   to pass, and discarded as a false guard.

`tests/Feature/Api/CacheSerializationTest` now asserts the flag is still `false` and that
no cached payload would need it widened, by doing the
`unserialize(serialize($v), ['allowed_classes' => false])` round trip itself — with a
self-check that a raw Eloquent collection *does* fail it, so the guard cannot quietly stop
detecting anything.

- Orders: `POST /orders/quote` writes nothing, so checkout can call it on every change.
  `POST /orders` requires `expected_total_paise` — the Action accepts null and skips the
  price check, and the API never does, so a total that moved between the quote and the
  pay button is a `409 PRICE_CHANGED` carrying both figures rather than a silent charge.
  `by_admin` is not accepted on cancel: it is the flag that skips the cancellation cutoff,
  so the controller always passes false. A test posts it anyway and proves it is ignored.
  Recipient details are sent as values, not an address id, because the order snapshots
  them — a test edits the saved address afterwards and asserts order history is unchanged.

### Layering

Every API controller goes through an Action. The check is one command:

```
grep -rn "Repositories\\\\" app/Modules/*/Http/Controllers/Api/
```

It returns nothing. Three places used to reach past an Action into a repository (colours,
the slug→product lookup for related/reviews, and the category lookup on the shop); the
Phase 1 session built `ListColoursAction`, `FindProductAction` and `FindCategoryAction`
and they are all wired.

**Still to build: Razorpay only**, and it is blocked on the client's API keys. When they
arrive, the one thing to get right is calling `MarkOrderPaidAction` from **both** the
client return and the webhook — it is idempotent precisely so both can arrive, and an
order must reach `awaiting_confirmation` even if the browser never came back.

## Phase 3 — Storefront Blade

- [x] Port FLOREX assets (CSS, JS, images) into Vite
- [x] `layouts/storefront.blade.php` + chrome components
- [x] Typed home sections — all seven components, rendering from `ResolveHomeSectionsAction`
- [x] Dynamic menu, banners — header nav and all three footer columns live, headings included
- [x] Home, shop, category, search, product detail
- [x] Offers page — listing and collection detail (see the offers bug below)
- [~] Cart, checkout — add-to-cart, quantity and wishlist forms now exist (they did not); checkout renders and is covered; placing an order is blocked
- [x] Firebase OTP login/verify screens in FLOREX visual language
- [x] Account: dashboard, profile, addresses (incl. promote-to-default), wishlist, orders, tracking
- [x] CMS pages: about, delivery, policies, FAQ via the `/{slug}` catch-all
- [x] Contact page — enquiry form on `SubmitContactFormAction`, `throttle:6,1` on the POST
- [x] Remove prototype remnants (`all-pages`, `approval-status`, "Approved only" labels)
- [x] Form UX: red `*`, per-field messages, scroll to first invalid
- [x] Address editing — the `PATCH /addresses/{address}` route had no UI; now has `/edit`
- [x] **Automated tests** — `tests/Feature/Storefront/**`, 130 tests over 20 files plus two base cases and a shared concern
- [~] Livewire components (05-12-2026) — `CartManager`, `WishlistToggle`, `CheckoutForm`
      (slots swap with the date) and `ShopFilters` (navigates to the filtered URL) are live,
      each with a no-JS fallback. `OtpLogin` waits on the Firebase credentials; `AddressBook`
      is not built — the server-rendered address screens cover it
- [x] **Every page re-templated on the FLOREX prototype markup** (05-12-2026): account,
      orders, cart, checkout, order received, product, shop, category, search, login/verify,
      CMS pages, contact, FAQ, offers. Seeded CMS bodies use the prototype blocks; re-run
      `ContentPagesSeeder` on an existing database to pick them up. Deliberate deviations:
      order-received wording (rule 5), phone-OTP-only login, pay button disabled until
      Razorpay, no newsletter/blog blocks (no requirement)
- [x] FAQ home section type (`faq_list`)
- [x] Cart badge — `CountCartItemsAction` + `CartCountComposer` (05-12-2026)
- [x] Content cache invalidation on admin save — verified: every admin Save action and
      importer calls the content cache's `forget()`

### Tests — the gap this phase shipped with

Phase 3 was handed over with **no automated tests at all**. Its verification was a set of
by-hand requests against a seeded database, which is why three of the defects below sat in
code that had been declared working. The suite is now `tests/Feature/Storefront/**`:

| File | Subject |
|---|---|
| `StorefrontTestCase` | Base: `withoutVite()`, `signIn()`, `setSettings()`, `seedStorefront()` |
| `RouteSmokeTest` | Every GET route against the seeded install, guest redirects, completeness guard |
| `RouteResolutionTest` | Which route claims a URL, and what counts as missing |
| `AddressScopingTest` | IDOR on `/account/addresses/{address}` — every verb |
| `OrderScopingTest` | IDOR on `/account/orders/{orderNumber}` and `/order/{n}/success` |
| `CartItemScopingTest` | IDOR on `/cart/{item}` — guest-token *and* user-id ownership |
| `WishlistScopingTest` | Scoping on `/account/wishlist/{product}` |
| `FormValidationMessagesTest` | Exact per-field wording for all eight Form Requests |
| `FormStandardRenderingTest` | Asterisk, inline message, `data-invalid`, error summary, aria association |
| `FormRequestAccessorNamesTest` | No accessor silently overrides an inherited Request method |
| `FlashMessagesAreSeenTest` | Every write confirmation reaches the page the customer lands on |
| `EveryWriteRouteIsReachableTest` | Every write route is pointed at by a form in a view |
| `CartJourneyTest` | The order journey driven through the rendered forms, not by posting |
| `BrowserShapedPayloadsTest` | Writes driven with the string types a browser actually sends |
| `RenderedFormsMatchTheirRoutesTest` | Every rendered form resolves to its route on the verb it submits |
| `OrderSuccessIsNotConfirmationTest` | Business rule 5 on the order-received page |
| `ApprovedReviewsRenderTest` | The review branches of the product page and home testimonials |
| `DateDisplayConventionTest` | `dd-mm-yyyy`, `dd-mm-yyyy HH:mm`, and the IST wall clock the customer booked |
| `CheckoutPageTest` | The checkout screen composing: cart lines, notices, payment methods, address book |
| `CheckoutDeliveryChargeTest` | What delivery charge is quoted, and against which address |
| `CheckoutDeliveryDatesTest` | Business rule 1 as rendered: lead time, advance window, blackouts, no-slot |

Four conventions, each there because the obvious version of the test proves nothing:

- **Every guard was watched go red before being called done.** Each IDOR case was re-run
  with the scoping removed from the repository or Action, confirmed failing, then restored
  and diffed. This caught one of my own weak guards: `assertSee('received')` on the
  success page was satisfied by the layout's `<title>Order received</title>`, so it stayed
  green with the heading rewritten to "Your order is confirmed!". It now asserts against
  `<main>` only.
- **IDOR asserts both halves** — the 404 *and* the victim's row unchanged afterwards. The
  404 alone also passes when a controller 404s because of a typo in its lookup.
- **Only `RouteSmokeTest` and `RouteResolutionTest` seed.** Their subject *is* the seeded
  install. Everything else states the rows it needs, so a changed seed value cannot
  quietly change what a test proves — and the rule-5 tests use sentinel setting values,
  because the copy they assert on is admin-editable and would otherwise be testing the
  seeder.
- **Vite is off** in the base case. `/public/build` is gitignored, so a checkout that has
  not run `npm run build` would fail every view test on a missing manifest — a failure
  about bundling, not about the route under test.

One test deliberately submits a **scraped** payload rather than a hand-written one:
`test_editing_the_default_address_leaves_it_the_default` reads the controls out of the
rendered page, because a hand-written payload carrying `is_default => 1` passes whatever
the form actually renders — and what the form renders was the bug.

Two of the guards here were weak on the first attempt and only the break-it-on-purpose
pass found them. Both are recorded in the test files, because the shape repeats:

1. `assertSee('received')` on the success page was satisfied by the layout's
   `<title>Order received</title>`, so it stayed green with the heading rewritten to
   "Your order is confirmed!". **A whole-page assertion can be satisfied by the chrome.**
2. "A pending review is not shown" had only a pending review, so the section fell to its
   empty state and the review *list* was never reached — removing the `status` filter from
   `ReviewRepository::approvedFor()` left it green. **An assertion behind a gate that is
   closed proves nothing about what is behind the gate.** It now approves one review to
   open the gate and asserts the pending one still does not show through it.

### Found and fixed by the tests

- **`/order/{n}/success` claimed a payment that may not have happened.** The money line
  hardcoded "Total paid" regardless of `payment_status`. It is a bookmarkable GET, so an
  order still at `pending_payment` reaches it, and rule 3 is prepaid-with-server-
  verification — such an order has paid nothing. Now `Total paid` only when
  `payment_status === Paid`, else `Order total`, both through `setting()` with fallbacks.
  Two new keys for the admin content screens: `orders.total_paid_label`,
  `orders.total_due_label`.
- **The inline error message was announced to nobody.** `x-form.input` emitted
  `aria-describedby="{name}-error"` while `x-form.field` rendered the message with no `id`
  at all, so the attribute referenced a non-existent element: a screen-reader user got
  `aria-invalid` and no message. `x-form.select` and `x-form.textarea` omitted the
  attribute entirely. The message now carries `id="{name}-error"` and all three controls
  point at it. Phase 4's admin forms reuse the same shape rather than inventing a second.
- **`/admin` resolved to the CMS page controller.** "Registered last so it never shadows a
  real route" only protects routes *above* it in the same file; a route file loaded
  **after** `routes/web.php` loses to it. `routes/admin.php` is loaded from the `then:`
  callback in `bootstrap/app.php`, so a bare `/admin` matched `/{slug}` and 404'd as "no
  such page" with `admin.home` unreachable behind it. The constraint is now
  `'(?!admin$)[a-z0-9-]+'`. Reported by Phase 4; guarded by asserting on the *matched
  route*, not the status, since both readings answer 404.
- **Editing the default address would have demoted it — and the web and API disagreed.**
  `UpdateAddressAction` writes whatever `is_default` it is handed, and an unchecked
  checkbox sends nothing at all. The web `AddressRequest::addressAttributes()` turned that
  absence into `false`, so a customer fixing a typo in their default address ended up with
  no default. The API's `StoreAddressRequest` has always used `array_intersect_key`, so an
  absent field stays absent and the same edit behaved **differently on the two clients** —
  the divergence shared Actions exist to prevent. Fixed at the root: the web request now
  intersects too, so an omitted field means "leave it alone" on both.

  Worth recording how it was nearly mis-fixed. The first attempt was a disabled checkbox
  in the view, which submits nothing either and so had the same bug; the second was a
  hidden `is_default=1`, which worked but only papered over a request that was wrong for
  every caller. Both were caught because the test posts the payload **scraped from the
  rendered page** rather than a hand-written one — a hand-written payload carrying
  `is_default => 1` passes whatever the form renders, which is the thing under test.
- **Guest redirects went to `/`, not the sign-in screen.** A Phase 4 change to
  `redirectGuestsTo` in `bootstrap/app.php` replaced Laravel's default else-branch with
  `'/'`, so every guest hitting `/account*` or `/order/{n}/success` landed on the homepage
  with the intended URL thrown away. Found by three of these tests going red between
  runs; fixed by Phase 4 in their own file. Worth knowing: `redirectGuestsTo` writes a
  **static** on `AuthenticationException`, set once when the HTTP kernel first resolves,
  so it leaks across tests in a process and a single-test run can mask it.
- **`ShopController` reached past an Action to a repository.** The sidebar's product
  counts called `CategoryRepository::activeWithProductCounts()` directly, which
  `CLAUDE.md`'s layering forbids. `Catalog\Actions\ListCategoriesWithCountsAction` was
  built after that controller was written; the controller now uses it, so the counts and
  the grid they link to apply the same sellable predicate.

- **Nothing in the storefront could add anything to the cart.** `POST /cart`,
  `PATCH /cart/{item}` and `POST /account/wishlist` all existed — route, controller, Form
  Request, Action, and tests of each — and **no view anywhere posted to them**. The
  product page listed its active variants with their prices as plain text and offered no
  way to choose one; the cart printed `Qty 2` as text beside a Remove button. So the cart
  was permanently empty, `/checkout` always redirected away, and the entire order journey
  was unreachable from the UI while every test passed.

  This phase's handover claimed "Cart, checkout — cart done incl. writes" and listed
  "POST cart writes" among the working server-rendered paths that made Livewire *an
  upgrade, not a prerequisite*. That claim was false in the way that matters: the
  controllers accept the writes, and no screen offers them. The variant list carried the
  comment "until the variant-picker Livewire component lands this is a plain priced
  list" — so add-to-cart had been deferred to a blocked dependency, which is the same
  mistake as the cart badge and far more consequential.

  **Why every test passed, which is the lesson rather than the oversight:** a test that
  posts to a route proves the route works, not that anyone can get there. Every write
  test in this suite calls `$this->post(route('cart.store'), [...])` directly. That is
  right for validation and scoping and **blind by construction** to a missing form — the
  test *is* the missing form.

  Fixed in `resources/views/`:

  - the product page now has an add-to-cart form, with the variant choice *inside* it as
    radio inputs rather than beside it as text. The pre-selected option is
    `GetDisplayPriceAction::displayVariant()` — the same variant the headline price
    quotes — so the price the customer read is the price in the cart if they change
    nothing. No active variant renders no form at all, since there is no price and
    nothing to add;
  - a wishlist form beside it for a signed-in customer, and a sign-in link for a guest,
    because posting to the auth-guarded route would bounce them and lose the intent;
  - the cart page's quantity is an editable field posting to `cart.update`, where it was
    text — a customer who wanted two of something had to remove the line and add it
    again.

  Two guards, because the gap needed both halves:

  - `EveryWriteRouteIsReachableTest` reads the route table, reads the views, and asserts
    every storefront write route is pointed at by a form — the mirror of
    `RouteSmokeTest`'s GET completeness guard. It would have caught this on day one.
    `login.confirm` is allow-listed with its reason (the Firebase script posts it), and a
    second test asserts that allow-list still names real routes.
  - `CartJourneyTest` drives the journey through the rendered forms: it reads each page,
    finds the form a customer would use, and submits the fields that form actually
    contains. A form that disappears, loses its variant input or points at the wrong
    route fails there rather than passing because the test knew the payload.

  Both watched go red: removing the three new forms flagged `cart.store` and
  `cart.update` as unreachable.

  **Two holes found in my own guards while building them**, both the same shape as the
  defect:

  - the reachability guard's view discovery used `glob('storefront/**/*.blade.php')`.
    PHP's `glob()` does not recurse, so `**` matched exactly one directory deep and
    `storefront/account/orders/*` was never read — which made the guard report the cancel
    form missing when it was there. Its discovery test passed throughout, because it
    asserted only that the concatenated markup exceeded 20,000 characters: **a size
    threshold cannot see a partial match.** It now walks recursively and names a file at
    each nesting depth that must be present.
  - the form scraper matched a form by its `action` alone. `cart.update` and
    `cart.destroy` are both `/cart/{item}` and differ only by their spoofed `_method`, so
    asking to remove a line submitted the quantity form. A form's verb is part of its
    identity; `findForm()` takes it now.

  The scraper is shared as `tests/Feature/Storefront/Concerns/SubmitsRenderedForms`, and
  consolidating `AddressScopingTest`'s copy into it exposed a third: that copy ran
  `//form//input` over the whole document, so it was also submitting the header's search
  field. **Every storefront page carries the search form, so no page has exactly one** —
  there is deliberately no "the single form on this page" helper.

- **Four write confirmations were displayed by nothing at all.** `CartController`
  flashed "Added to your cart." and "Item removed."; `WishlistController` flashed
  "Saved to your wishlist." and "Removed from your wishlist." Five pages each carried
  their own copy of the `session('status')` block, and the cart, product and shop pages
  had none — so those four messages were written into the session and read by no view.
  `resources/js/storefront/toast.js` was registered in `storefront.js` and **never called
  by anything**, so there was no client-side path either: the only producers it documents
  are a Livewire component (blocked) and a manual `window.florexToast(...)` call that
  does not exist. A customer added a bouquet to their wishlist from the product page and
  was told nothing.

  `.flash-status` also had **no CSS**, so on the five pages that did render it, it was an
  unstyled paragraph in the body text.

  Fixed in one place: `x-storefront.flash` rendered by the storefront layout, the five
  per-view copies removed, and the band styled in `storefront/extensions.css`. The same
  argument as the chrome composer and `x-form.label` — a page cannot forget what the
  layout renders, and these assertions now hold for pages nobody has written yet. The
  toast module stays for transient client-side messages that have no page load behind
  them; server-rendered markup is the right carrier for "this was saved", because it
  survives a screen reader reaching it and does not vanish after 2.6 seconds.

  Found by applying Phase 4's observation that **anything only a human reads is unguarded
  by construction**: the write succeeds, the database is correct, the redirect is correct,
  and the suite is green whether or not the customer is ever told.
  `FlashMessagesAreSeenTest` follows each redirect and asserts the words on the rendered
  page — `assertSessionHas('status')` alone passes against a page that renders nothing,
  which is precisely what shipped. Verified by removing the component from the layout:
  **9 of 10 went red**, and the one that stayed green asserts a message's *absence* on a
  refused cancellation, which removing the renderer cannot break.

### Found here, fixed by Phase 4 — admin-actor relations resolved to customers

Found while covering the review branches, which Phase 4's moderation screens made
reachable for the first time. Phase 4 had correctly repointed the *columns* at
`admin_users` (`orders.confirmed_by`, `orders.rejected_by`,
`order_status_history.changed_by` with a `changed_by_type` discriminator,
`reviews.approved_by`). The **Eloquent relations had not moved with them** — all four were
still `belongsTo(Customers\Models\User::class)`, so resolving one looked the id up in the
**customers** table: null if no customer shared it, and otherwise *the wrong person*.
Verified concretely — a history row recorded by admin #1 ("Priya the manager") resolved
`changedBy` to customer #1 ("Alice the customer").

Nothing rendered them, so it was latent rather than live. But it is the "correct-looking
output that is wrong about *whose*" shape, and `changed_by_type` already existed to
disambiguate — `changedBy()` simply ignored it.

**Fixed by Phase 4**, and better than a repoint. `confirmedBy()`, `rejectedBy()` and
`approver()` now point at `AdminUser`. `OrderStatusHistory::changedBy()` was **deleted**
rather than repointed: `changed_by` holds a customer id on a self-cancellation and an
`admin_users` id on a confirmation, so any single `belongsTo` is wrong half the time — and
wrong by returning a real person from the other table. It is replaced by
`OrderStatusHistory::actor(): User|AdminUser|null`, resolving through `changed_by_type`.

The part that touched Phase 3: `OrderStatusHistoryRepository::timeline()` eager-loaded
`changedBy`, and `timeline()` feeds the **customer-facing** order tracking page. Two things
followed, and the second stood even once the relation was correct:

- the actor was already loaded on that page and one Blade line from being rendered;
- a customer has no business knowing which member of staff touched their order, so it
  should not be loaded there at all.

Phase 4 took both: `timeline()` no longer loads the actor, so the storefront is not handed
a name it should not print rather than being handed a correct one it must remember not to.
`OrderScopingTest::test_the_tracking_timeline_names_nobody_who_moved_the_order` is kept —
it now asserts something the repository cannot supply even by accident, and it constrains
the **view**, so the next person to add an actor line has to reach for `actor()`
deliberately. Its fixture still collides a customer id with the admin id space, so a
reintroduced `belongsTo(User)` would be caught handing back a real person rather than null.

Still on `users` and not yet reached by any admin screen: `media.uploaded_by`,
`contact_submissions.handled_by`. Same shape, not yet live; recorded in Phase 4's section.

### Docs corrected against the code

`docs/04-storefront/pages.md` and `components.md` both described a storefront that was not
the one built:

- `pages.md` gave `/category/{slug}` and `/search` separate views (`storefront.shop.category`,
  `storefront.shop.search`). All three listings share `storefront.shop.index` — one code
  path. `/offers/{slug}` was missing altogether, and `account.orders` is `account.orders.index`.
- `pages.md` still reported the seeded `/categories` menu link as broken. It was fixed in
  `ContentMenusSeeder`; both items point at `/shop`.
- `components.md` listed `x-product.gallery`, `x-product.variant-picker`,
  `x-product.pin-check` and `x-review.list` as components. **None of those files exist** —
  all four are inline in `storefront/product/show.blade.php`, each appearing on one page.
  It also omitted `x-form.field` and `x-form.textarea`, and credited the
  scroll-to-first-invalid behaviour to `x-form.error-summary` when it belongs to
  `resources/js/storefront/form-errors.js` keying off `data-invalid`.

Delivered:

- **Assets.** 10 images to `public/images/florex/`, the three prototype stylesheets to
  `resources/css/storefront/`, new Vite entries `storefront.css` (45.3 kB) and
  `storefront.js` (2.9 kB). Tailwind is deliberately not imported into the storefront
  bundle — its preflight reset would collide with the prototype's own base styling.
- **One CSS transform.** Every `font-size` scaled by 1.2. The prototype's `js/main.js`
  walked the DOM on load and wrote inline font sizes on every text-bearing element to get
  a 20% bump; as every prototype size is `px` with no `rem`/`em`, baking 1.2 into the
  stylesheet is exactly equivalent and loses the flash of unscaled text and the
  unoverridable inline styles. Documented at the top of `resources/css/storefront.css`.
- **JS rewritten** as six focused modules — toast, hero slider, gallery, accordion, filter
  drawer, form errors. The prototype's hardcoded product array, client-side price map and
  client-side filtering were **not** carried over: filtering, sorting and paging are
  server-side, so the result count, the sort and the pagination can never disagree.
- **16 Web controllers**, thin, delegating to Phase 1 Actions. No queries in controllers.
- **8 Form Requests** under `Http/Requests/Web/**`, each with per-field messages. None
  uses an accessor name that collides with `Illuminate\Http\Request` (`date`, `json`,
  `file`, `input`, `cookie`, `header`, `user`) — such a collision fails at class load.
- **44 Blade views and components** (20 pages, 24 components), including `x-product.price` as the single money
  formatter and `x-product.display-price` as the single "which variant do we quote" rule.
- **38 web routes** (every verb, counted as routes handled by a `Http\Controllers\Web`
  class plus the `/register` redirect). A route is registered only in the change that
  creates its controller. The one public write, `POST /contact`, is throttled.

  *An earlier version of these two lines said "43 views" and "62 web routes". The view
  figure was one short of what was on disk and the route figure counted the whole route
  table, API included. Both now state what they count, because a bare number nobody can
  reproduce is not a fact.*

Originally verified **by hand** against the seeded database — which is the gap the test
section above closes, and why several of the defects listed there sat in code already
declared working. The by-hand findings, now all under automated test: all 14 page routes
return 200, a missing product and an unknown slug return 404, guest access to `/account`
redirects, an empty
cart redirects off `/checkout`, the PIN check renders both the serviceable and the
non-serviceable branch, money renders as `₹1,095` with real discount percentages, and the
homepage renders all six seeded sections in admin order. Testimonials correctly do not
render — there are no approved reviews on a fresh install.

### Blocked

- ~~**`composer require livewire/livewire` was denied.**~~ Resolved: Livewire v4 is installed
  and four components are live (see above). Original note: Livewire is a locked decision in `CLAUDE.md` and six components need it:
  `ShopFilters`, `CartManager`, `CheckoutForm`, `WishlistToggle`, `AddressBook`,
  `OtpLogin`. Needs an explicit approval from the project owner. Nothing was worked around:
  every screen above has a working server-rendered path (GET filter form, GET PIN check,
  POST cart writes), so Livewire is an upgrade to those, not a prerequisite.
- **Placing an order** needs the Razorpay keys. An order must never exist without a
  server-verified payment (business rule 3), so `POST /checkout` is deliberately unwritten.
- **Firebase service-account JSON** — the OTP screens and the token-exchange path are
  built against the `VerifiesFirebaseTokens` seam, but a real sign-in cannot complete
  until the credentials land.

### ~~Open — the cart badge always reads 0~~ Fixed 05-12-2026 (see components.md)

Not blocked on anything external; left undone because the fix is outside this phase's
ownership. `x-storefront.header` takes `cartCount` as a prop and the layout defaults it to
`0`. **Nothing supplies it**, so the badge reads `0` on every page for every visitor,
including a customer with a full cart.

The header's comment says it waits on the `CartManager` Livewire component, but it does
not need one: Livewire would make the badge update without a page load, and a count that
is always wrong is worse than no badge. What it needs is one read the Cart module does not
expose yet —

- `CartRepository` has no count method; `findForUser` / `findForSession` both eager-load
  `items.variant.product`, far too much for a badge.
- `GetCartAction` **creates** a cart when there is none, so it must never be called from
  the chrome — that would write a `carts` row for every visit, bots included.

so a `Cart\Actions\CountCartItemsAction` over a new `CartRepository::countItems()` taking
the user id or the guest session token and returning an int without creating anything,
plus a composer on `components.layouts.storefront` registered by `CartServiceProvider` —
in the Cart module rather than in Content, so Content takes no dependency on Cart.

The route, the view and the prop are all in place; this is one Action and one composer
away. Written up at the foot of the chrome section in
[components.md](04-storefront/components.md).

### Fixed in this phase's own code

- **Breadcrumbs silently dropped a duplicate crumb.** `x-storefront.breadcrumbs` took its
  trail as a `label => url` map, so two crumbs sharing a label collided on the array key
  and one vanished. Reachable on the product page: a product named "Roses" inside the
  seeded Roses category rendered `Home / Roses` instead of `Home / Roses / Roses` — one
  admin entry away, not hypothetical for a flower shop. The trail is now an ordered list
  of `['label' => …, 'url' => …]`. Display text is not an identity and must never be a
  key. Verified by rendering the component with two identical labels: 3 crumbs now, 1
  before.
- **The footer attached contact details by loop position.** It used `$loop->last`, meaning
  "the Customer Service column". Once a column could be absent — which it could as soon
  as menus became skippable — hiding Customer Service would have moved the address under
  Explore. Now keyed off `MenuLocation::FooterService`. The general shape:
  position-as-meaning (slide one, the primary image) is fine; position-as-proxy-for-
  identity is the latent bug. An audit of all 43 views found this as the only instance.

### Found during Phase 3

- **Warm-cache `TypeError` across every cached repository.** `config/cache.php` shipped
  Laravel 13's `'serializable_classes' => false`, so `DatabaseStore::unserialize()` ran
  with `allowed_classes => false` and every cached Eloquent collection came back as
  `__PHP_Incomplete_Class` — correct on the first request, a 500 on the second. Reproduced
  against MySQL from outside the app: every page returned 200 then 500 then 500.
  Fixed in Phase 1 by `App\Support\Cache\ModelCache`, which caches raw uncast attributes
  and rehydrates, so no Eloquent object is ever serialized. Write-up in
  [caching.md](01-architecture/caching.md).

  Scope was wider than this session first reported: **nine** cached reads, not seven, and
  the two that mattered most were missed here — `SlotRepository::active()` and
  `PincodeRepository::active()` feed `AvailableSlotsAction` and `AvailableDatesAction`, so
  the second load of checkout lost its date and slot pickers. That is a broken checkout,
  not a cosmetic listing failure. This session also wrongly listed `ProductRepository`
  as affected; its reads are live and were never at risk.

  **Two test blind spots, not one.** `phpunit.xml` sets `CACHE_STORE=array`, and
  `ArrayStore` is built with `serializesValues = false`, so under test the object is held
  by reference and never serialized. But the obvious fix — pointing a test at the
  `database` store and reading twice — *also* passes with the broken config, because on
  sqlite the poisoned key comes back as an `array` rather than an
  `__PHP_Incomplete_Class`, so the repository simply recomputes and returns a good
  Collection. A live-store read proves nothing here. The guard that works asserts on the
  `serialize()` / `unserialize($value, ['allowed_classes' => …])` round trip itself — the
  exact operation `DatabaseStore::unserialize()` performs — and walks the restored graph
  for `__PHP_Incomplete_Class`. *Blind spots identified and guard written by the phase 2
  session.* Phase 1's `DomainTestCase::withSerializingCache()` plus
  `CachedReadsSurviveTheCacheTest` now exercise all nine reads twice under production's
  actual configuration, asserting the casts survive too.

  **Settled.** Two fixes landed independently for a while — `ModelCache` and an explicit
  `cache.serializable_classes` allow-list in `config/cache.php`. The allow-list has since
  been reverted: `serializable_classes` is back to Laravel's `false`, because a list that
  must be updated whenever something new is cached, or production breaks silently on the
  second request, is a worse invariant than never caching objects at all. `ModelCache` is
  the single fix, and eight repositories go through it (`SettingsRepository` was always
  safe — it caches a plain string map).

  **The rule this leaves for every phase, Phase 3 included:** never cache a model, a
  collection of models, or anything holding a `Money` or a `Carbon`. Anything cacheable
  goes through `App\Support\Cache\ModelCache`, which stores raw attribute rows and
  rehydrates. This applies to any storefront view composer or repository added later.
- **Display-variant divergence — found, then properly closed.** The storefront grid and
  the API would have quoted different variants for the same product: both used "the
  admin's default variant" but fell back differently, the storefront to the
  first-loaded variant and the API to the cheapest active one. Repository load order is
  not a price, so the API's rule was the right one.

  Aligning the two left a worse problem: two implementations that agreed. Nobody
  re-checks agreement, and the next pricing change touches one side. Now closed properly
  — `Catalog\Actions\GetDisplayPriceAction` is the single definition of both the variant
  choice and the discount percentage, and the storefront holds no copy. `x-product.price`
  no longer computes a percentage at all; it is passed one. A visible consequence of
  deduplicating: the shared Action rounds **down**, so a badge that read 17% now reads
  16% and a 19.9% saving can never advertise as 20%.
- **Every seeded offer resolves to zero products.** `OffersSeeder` writes
  `selection_config` as `{"category_ids":[1]}` while `GetOfferAction::categoryProducts()`
  reads `$config['category_id']`, so the key is never found and all three category-mode
  offers return nothing — the Offers page renders its empty state throughout even though
  the categories hold active products. Reported to Phase 1; the storefront needs no
  change once the key matches. **Fixed in Phase 1**, and the underlying inconsistency
  settled rather than patched: `category_ids` is canonical, a selection expands to all
  the categories it names, and both resolvers now read one shared
  `Catalog\Data\CategorySelection` which still accepts the legacy singular key so no
  saved config silently empties. All three seeded offers resolve products; verified by
  request — `/offers/classic-roses` renders 3 cards.

  Worth recording why no test caught it: a config-key mismatch produces an *empty*
  result, not an error, so the existing assertion that the Action returned a non-null
  `OfferWithProducts` passed happily on zero products. Shape assertions sail past this
  class of bug; only asserting non-empty against real seeded data catches it.

## Phase 4 — Cuba admin

### Full Cuba design conversion — 08-12-2026 `[x]` completed

- [x] SCSS rebuilt from the **full** Cuba kit (`Cuba design/laravel.zip` -> `cuba-laravel/public/assets/scss`, `@use` modules) in `resources/scss/admin/cuba/`; brand colour via `$primary-color` + `themes/_root.scss`; two invalid Cuba rules removed so the minifier passes
- [x] `_florex.scss` no longer overrides any Cuba component (old `.card/.row/.btn/.badge/table/input` overrides deleted)
- [x] Layout: Cuba loader, Rubik/Roboto fonts, `page-title` + breadcrumb on every page (`breadcrumbs` prop), Cuba footer; sidebar badge placed as in Cuba
- [x] Shared components: `card`, `field` (form-label / form-control / invalid-feedback), `widget` (Cuba `widget-1`), `messages` (alert-light-*), `import-form` (Bootstrap collapse); list table shell = `table table-hover` + `thead.bg-primary` + `pagination-primary`
- [x] Sign-in page = Cuba `login-card`
- [x] All module views converted: catalogue, content, delivery, promotions, customers, orders, reviews (badge-light-*, btn btn-*, form-switch, cards)
- [x] Dashboard redesigned: welcome banner, quick actions (ability-gated), 5 stat widgets, 3 delivery-day cards with capacity bars (`admin/dashboard/*` partials)
- [x] Admin suite green: 212 tests
- [ ] Visual check of every screen with a real admin login (dashboard checked via a test-rendered preview only)
- [x] Sidebar "Confirmation queue" badge overlap - moot: the item was removed 18-12-2026 (badge now on Dashboard)

- [x] Cuba skin (05-12-2026, owner approved adding `sass`): `resources/scss/admin/style.scss`
      is a second Vite entry. Taken from `Cuba design/laravel.zip`: Cuba's precompiled
      Bootstrap 5.3, its variables, mixins, base and 10 component partials. Left out: the
      66 demo page partials, the layout/theme partials (they style Cuba's demo markup and
      need its JS), the switch partial (invalid selectors break the minifier) and every
      demo image. `_florex.scss` maps the panel's own classes onto Cuba's palette, with
      the FLOREX brand colour in place of Cuba's purple; the inline `<x-admin.styles>`
      block is gone. Tests run `withoutVite()` from the base TestCase.
- [x] **Cuba's own layout** (05-12-2026): `page-wrapper` / `page-header` / sidebar /
      `page-body` / footer markup and Cuba's JS (sidebar menu, simplebar, feather) from
      `public/admin/cuba`; Cuba's layout, header, sidebar, footer and responsive SCSS now
      compiled in. Sidebar icons come from Cuba's SVG sprite (an `icon` per nav item,
      every one checked against the sprite in `AdminNavigationTest`)
- [x] Sidebar rebuilt to the FLOREX menu (`config/admin-nav.php`): Dashboard, Orders,
      Catalogue, Customers, Promotions, Delivery, Content — each item gated by its ability
- [x] Admin auth + roles; new `customers.manage` ability (Super admin, Manager)
- [x] Dashboard — awaiting confirmation, orders and takings today and over 30 days,
      next three delivery days by slot (nearly full / full), reviews waiting, new messages
- [x] Catalog CRUD (products, variants, galleries, categories, colours)
- [x] **Order confirmation queue** (business rule 5)
- [x] Orders list + order detail, with fulfilment steps; delivery-date filter
- [x] Serviceable PIN codes
- [x] Delivery slots + capacity, month calendar, blackout dates
- [x] Coupons and offers
- [x] Review moderation (pending by default; published reviews can be turned down)
- [x] Content: settings, pages, FAQs, banners, home sections, menus (HTML sanitised on save)
- [x] Media library (refuses to delete an image still in use)
- [x] Customers (list, detail, disable = revoke tokens)
- [x] Contact submissions (Customers > Messages; New / In progress / Closed)
- [x] Livewire tables on every list: highlighted header, server-side pagination, sortable
- [x] CSV / XLSX / XLS export on every list; import on every list of configuration data.
      **Deviation:** orders, reviews, customers, contact messages and media are export-only,
      because importing them would forge sales, reviews, identities or customers' words.
- [ ] Notification template screen (not in this brief)

Built 05-12-2026 in commits e21e41d … 4cdb5cd; 777 tests, full suite green.
93 admin tests under `tests/Feature/Admin/`, full suite green.

- **Orders list and detail** — the panel's last operational hole. The confirmation queue
  reads only `awaiting_confirmation`, so an order **disappeared from the panel the moment
  it was confirmed**: staff had no way to look up an order a customer phoned about. That
  is rule 5 read backwards — confirmation is a step, not an end state. The list is
  unfiltered by default with the status filter as the admin's choice, searchable by order
  number, phone or recipient, and the detail screen carries the address, the special
  instructions, the charge breakdown, the status history and the rejection reason the
  customer was given. Fulfilment steps are offered **only where the transition is legal**,
  so the screen cannot show a button the domain will refuse, and the advance form
  validates against fulfilment statuses only — confirming, rejecting and cancelling carry
  their own abilities and, for rejection, a refund.
  Verified by scoping the list to `awaiting_confirmation` on purpose: 5 of 14 tests red,
  and the 9 that stayed green are the detail, authorization and fulfilment ones, which do
  not depend on the list's scope.
  The reachability guard was run **as this was built rather than after**, which is the
  point of having it — `admin.orders.advance` was covered before it was claimed.

`EveryAdminWriteRouteIsReachableTest` asserts that every admin write route is pointed at
by a form in an admin view — lifted from the phase 3 session, who built it after finding
that **nothing in the storefront could add anything to the cart**: routes, controllers,
Form Requests and tests all present, and no view posting to any of them. It caught the
same shape here on its first run — `admin.delivery.pincodes.update` had a route, a
controller, a Form Request and a passing test, and no form, so an admin could add a PIN
code and toggle it but **could not rename an area or change a delivery charge**, while
this file said PIN codes were done.

The lesson is why the tests passed: a test that posts to a route proves the route works,
not that anyone can reach it. `$this->patch(route(...))` is right for validation and
authorization and blind by construction to a missing form — the test *is* the missing
form. The guard walks views **recursively** (`glob()` with `**` reads one directory deep
and silently skips the rest) and its discovery test names a file at each nesting depth,
because a size threshold cannot see a partial match.

Building the form then exposed a **live 500**: a browser submits `"7500"`, the `integer`
rule accepts a numeric string without converting it, and `MoneyCast` refuses one — so
every delivery charge entered through the form would have thrown from inside Eloquent.
The earlier test passed an int, which is exactly why it was invisible. Fixed by casting at
the **boundary accessor** rather than relying on the persistence cast: `chargePaise(): ?int`
now both converts and, if the conversion is ever removed, fails at the request naming the
method instead of several layers deep in a model. Both are 500s; only one says where to
look. Boolean assertions in the delivery tests were also tightened from
`assertTrue((bool) $x)` to `assertSame(true, $x)` — the cast made them pass for `"1"` and
`1` alike.

`AdminFlashMessagesTest` follows each write's redirect and asserts the words on the
**rendered page**, because `assertSessionHas('status', ...)` alone — which is all the
toggle tests originally had — passes against a layout that renders nothing. The phase 3
session shipped exactly that on the storefront: four confirmations written to the session
and read by no view. Verified by breaking the renderer: 6 of 7 red, and the one that
stayed green asserts the *errors* block and an absence, so a missing success renderer
cannot affect it.

Writing it surfaced a small real defect in the `DomainRuleException` web renderer:
`back()` falls back to `/` when a request carries no referer, which would bounce a member
of staff out of the panel and onto the customer storefront carrying an admin error
message. It now falls back to the dashboard for `admin*` requests.

`FormRequestAccessorNamesTest` guards the `Requests/Admin/` and API-level `Requests/`
directories against an accessor overriding something it inherits — lifted from the phase 3
session's storefront version, which is deliberately scoped to `Requests/Web/` so a failure
in one lane does not redden the other's suite. It exists because of the PIN-code bug below.
The collision has three shapes and only the last two are catchable: a **signature-
incompatible** name (`date()`, `json()`, `user()`, `input()`, `validated()`) is a fatal at
class load and needs no guard — it cannot ship quietly; a **signature-compatible** name is
silent, and `method()` is the realistic one here, since an accessor returning a payment or
dispatch method would replace the HTTP verb for every caller including middleware; and
`attributes()` is a documented hook used by accident. Both guards verified red — by
reintroducing `attributes()`, and by adding a `method()` accessor.

- **Delivery administration** — serviceable PIN codes and slot capacity, rules 2 and 4.
  Until these screens existed, serving a new locality or widening a slot for a busy
  weekend meant an `INSERT` by hand. The interesting part is **cache invalidation**:
  `PincodeRepository::active()` and `SlotRepository::active()` are cached forever, so
  `SavePincodeAction`/`SaveSlotAction` forget their key on every write — otherwise a PIN
  added in admin stays invisible to the storefront's serviceable list. Rule 2's and rule
  4's *authoritative* checks (`findActive`) already read live, so a deactivated PIN or
  slot is refused at checkout regardless; the cache only affects what a customer is
  *offered*, which is the difference between a lost order and a wrong one.
  Neither screen offers a delete. Deactivating is the reversible version of the same
  decision, and `orders.delivery_slot_id` restricts on delete anyway.

Date display on the admin screens is guarded by `AdminDateDisplayTest`, prompted by the
phase 3 session noticing the storefront had an equivalent guard and the admin did not.
The stake here is operational rather than cosmetic: the confirmation queue is what someone
reads before accepting an order, so a delivery date shown a day out means flowers prepared
for the wrong day, with nothing erroring. Every fixture date is deliberately
**midnight-adjacent**, because between 00:00 and 05:30 IST is the only window where a UTC
reading lands on the previous calendar day. Verified red by changing `Dates::ist()` to
`->utc()`: the delivery date shifted to `04-12-2026` and 18:00 became 12:30.

Delivered:

- **A 10th module, `Admin`** (`Florex\Admin`), PSR-4 registered with its own
  ServiceProvider. It owns admin accounts, roles and panel chrome only — a per-feature
  screen belongs to its own module (`Orders\Http\Controllers\Admin\…`), as
  [`05-admin/screens.md`](05-admin/screens.md) maps them.
- **`admin_users`, separate from `users`.** Customers are email-keyed with no password
  column at all (D4); staff sign in with email and password. Sharing the table would
  reopen exactly what D4 closed. `role` and `is_active` are deliberately not mass
  assignable, and `role` defaults to the narrowest value so a row written without one
  grants least access.
- **Four roles gating on abilities, not on roles.** `AdminAbility` names what a route
  needs (`orders.confirm`); `AdminRole::abilities()` is the single place that answers who
  holds it. Every authenticated admin route carries an `admin.can:` middleware — an
  unknown ability string is a 403, so a typo fails closed. Sign-in is throttled 5 per
  5 minutes keyed by **email and IP**, so one attacker cannot lock an admin out of their
  own panel by failing on purpose.
- **The rule-5 confirmation queue**, with confirm and reject. Rejection's reason is
  **required** — the customer has already paid and is told it. The screen decides
  nothing: the refund, the slot release and the coupon release are all
  `RejectOrderAction`'s.
- **Review moderation**, which closed a loop phase 2 had left open: submission lands
  everything `pending` and nothing else in FLOREX could publish a review, so every review
  a customer wrote was invisible forever and the home testimonials section could never
  fill. Added `Catalog\Actions\{ApproveReviewAction, RejectReviewAction}` plus the
  moderation reads and writes on `ReviewRepository`. Three things worth knowing:
  `rating_avg`/`rating_count` are denormalised onto the product and move **only** on
  moderation, recomputed from approved rows inside the same transaction; turning down a
  published review removes its effect on the average rather than just hiding it; and a
  rejected review is **kept**, because the unique index on (product, customer) is what
  stops one customer reviewing twice, so deleting it would hand them an unlimited retry.
  Both Actions are idempotent, so a double-click cannot double-count.

### Bugs found and fixed while building it

1. **Admin actions would have been attributed to random customers.** Six columns across
   four modules record an admin actor (`orders.confirmed_by`/`rejected_by`,
   `order_status_history.changed_by`, `reviews.approved_by`, `media.uploaded_by`,
   `contact_submissions.handled_by`) and all foreign-keyed `users`, because phase 1
   assumed staff lived there. With staff in `admin_users`, admin #7 confirming an order
   would read back as **customer #7** having done it — wrong silently, in the audit
   trail. Fixed for Orders: `confirmed_by`/`rejected_by` now reference `admin_users`, and
   `order_status_history` gained `changed_by_type` (`Orders\Enums\OrderActorType`:
   customer, admin or system) because that column legitimately holds either — a customer
   cancels their own order, an admin confirms it. Six phase 1 tests were passing a
   customer id as the admin and the new foreign key caught every one.
   `reviews.approved_by` was repointed with the moderation screen.
   **Still outstanding:** `media.uploaded_by` and `contact_submissions.handled_by` keep
   the old `users` key until the screens that write them are built. Repoint each one then.
4. **The columns moved; the Eloquent relations did not.** Found by the phase 3 session,
   and it is the same bug one layer up from (1): `Order::confirmedBy()`,
   `Order::rejectedBy()`, `Review::approver()` and `OrderStatusHistory::changedBy()` were
   all still `belongsTo(User::class)` over columns now holding `admin_users` ids. That
   does not error — it resolves to **whichever customer happens to share the id**, so
   admin #1's confirmation read back as customer #1 having done it.
   The first three now point at `AdminUser`. `changedBy()` was **removed entirely** rather
   than repointed: `changed_by` holds a customer id on a self-cancellation and an admin id
   on a confirmation, so *any* single `belongsTo` is wrong half the time. It is replaced by
   `OrderStatusHistory::actor()`, which resolves through `changed_by_type` and returns null
   for a system transition. A relation is the wrong shape for a column with two id spaces.
   `OrderStatusHistoryRepository::timeline()` also stopped eager-loading the actor — that
   timeline feeds the **customer's** order tracking, and a customer has no business knowing
   which member of staff touched their order.
   Guarded by `tests/Feature/Admin/ActorAttributionTest`, whose fixture deliberately gives
   an admin and a customer the **same id** so a wrong relation returns a real person
   rather than null — and which was verified red against each broken relation before being
   called done.
2. **A refused business rule reached staff as a 500.** `DomainRuleException` was only
   rendered for JSON, so two admins clicking Confirm on the same order showed the second
   a crash page. Blade requests now redirect back with the message where a form error
   goes, keyed by the exception's `field()` when it has one. This also means the
   storefront checkout gets `CART_EMPTY`, `SLOT_UNAVAILABLE` and `PRICE_CHANGED` as
   inline errors for free.
3. **A guest-redirect regression I caused in `bootstrap/app.php`.** Adding the admin
   branch to `redirectGuestsTo` replaced Laravel's default else-branch with `/`, which
   sent storefront guests to the homepage instead of the sign-in form and discarded the
   intended URL. Caught by three phase 3 tests within minutes. `redirectGuestsTo` is
   all-or-nothing — there is no way to add one surface and leave the rest alone.

### Blocked

- ~~**The Cuba skin.**~~ Resolved — see the Cuba skin and layout lines above. Original note: `Cuba design/laravel.zip` (146 MB) is still unextracted. Its SCSS
  (`starter-kit/public/assets/scss`) needs the `sass` npm package to compile, which
  `package.json` does not have; adding it needs the owner's approval. The alternative is
  Cuba's precompiled `assets/css/style.css` (2.4 MB) plus `vendors/bootstrap.css`, which
  needs no package but clashes with the panel's own class names (`.row`, `.card`, `.btn`)
  and so means restyling every admin view. The panel therefore ships with a self-contained `<style>` block today: it
  renders and works with no build step, and the Cuba skin replaces that block rather than
  the markup.
- ~~**`/admin` (bare) 404s.**~~ **Resolved by the phase 3 session**: the storefront's CMS
  catch-all now excludes the prefix (`->where('slug', '(?!admin$)[a-z0-9-]+')`), so
  `/admin` reaches `admin.home` and redirects to the dashboard. Verified by matching the
  route. Note for anyone adding a **third** top-level surface on its own route file: it
  has to be added to that exclusion, because "registered last" only protects routes above
  it in the same file.
- **`spatie/laravel-permission` is NOT installed.** `05-admin/cuba-integration.md` names
  it, but the four roles are fixed and specified up front, so they are an enum here
  rather than editable rows — and a dependency change needs the owner's approval.
  `AdminRole::abilities()` is the seam to replace if roles must become admin-editable.

## Phase 5 — Notifications

- [x] FCM push channel
- [x] Mail channel
- [x] SMS driver interface (WhatsApp left pluggable)
- [x] Database channel for in-app notification centre
- [x] Admin-editable templates per event per channel
- [x] Transactional events: placed, confirmed, rejected + refund, payment, out for
      delivery, delivered, cancelled, review request
- [x] **Scheduled day-before delivery reminder**
- [~] Admin alerts — five of six wired: confirmation queue, review pending
      (`Catalog\Events\ReviewSubmitted`), contact submitted
      (`Content\Events\ContactFormSubmitted`) and slot near capacity
      (`Delivery\Events\SlotNearCapacity`, fired once when a booking crosses
      `delivery.near_full_percent`) on 05-12-2026; **low stock
      (`Catalog\Events\VariantStockLow`) on 08-12-2026** — see the stock column below.
      Left: `payment.received` only, blocked on Razorpay keys
- [x] Queue worker + scheduler configured
- [x] **The 9 notification-centre API endpoints Phase 2 listed as not built** — 7 under
      `/notifications` plus the 2 `/devices` ones, which Phase 2 had already shipped in the
      Customers module

67 feature tests under `tests/Feature/Notifications/`, full suite green at **538**.

### The one decision that shaped everything else

**An active `notification_templates` row is what enables a channel.** The event/channel
matrix in [`02-modules/notifications/actions.md`](02-modules/notifications/actions.md) is
what the seeder *writes*, not a rule in code.

This replaced the planned `notify.<event>.<channel>` settings described in that module's
`admin.md`. The templates table is already unique on (`event`, `channel`), so a boolean per
event per channel would have been a second source of truth for the same fact — and they
would eventually disagree, leaving a channel "enabled" with no copy to send, or "disabled"
with an active template. One flag, on the row that holds the words. `admin.md` has been
corrected, because Phase 4 builds that screen from it.

### Delivered

- `app/Modules/Notifications/` — 12 Actions, 5 repositories, 4 channel drivers behind
  `Contracts\NotificationChannelDriver`, 5 listeners, one queued job, one artisan command.
  Nothing over 300 lines.
- **One queued job per channel**, not one job per notification. A bounced email must not
  stop the SMS, and a single job covering every channel would, on retry, re-send the ones
  that had already succeeded.
- Idempotency is a **unique index, claimed before the job is queued** — not a
  read-then-write, which two workers picking up the same retry would both pass. The key
  carries the channel; without it the email would claim it and every other channel would be
  skipped as a duplicate.
- Transports sit behind `Contracts\SmsGateway` and `Contracts\PushSender`, so the whole
  path — template, log row, idempotency — runs on a machine with no Firebase credentials
  and no SMS account. `FirebasePushSender` **deletes** tokens FCM reports unknown or
  invalid, which retires the planned weekly `PruneStaleDeviceTokensAction` sweep: it is
  both sooner and more accurate than guessing which tokens are dead.
- `notification_preferences` is a new table in this module rather than columns on `users`.
  `users` is the Customers module's, and marketing consent is this module's concern —
  columns there would have made Phase 5 un-removable. A customer with no row is opted in.
- Mail renders the admin-edited body as an escaped `htmlString`, with **no Blade view**.
  The copy lives in `notification_templates`; a view file would be a second place the same
  words could live — and `resources/views/**` belongs to other phases.
- The scheduler entry is registered from this module's own ServiceProvider via
  `callAfterResolving(Schedule::class, ...)`, not `bootstrap/app.php`, so the entry lives
  with the job that needs it and two phases never contend for that file.

### Bug found and fixed: the reminder would have arrived at lunchtime

`app.timezone` is `Asia/Kolkata`, so **Eloquent writes and reads every datetime in IST**,
not UTC — despite what the Conventions table in `CLAUDE.md` says about storing UTC. The
reminder was first computed as 18:00 IST and then converted with `->utc()` before storing,
which wrote `12:30`; the model's `datetime` cast read that straight back as **12:30 IST**.

Every customer would have been reminded at 12:30 the day before instead of 18:00, and
nothing would have errored. The fix is to store the IST value as-is, which is also what
every other datetime in the project does — `placed_at`, `confirmed_at` and the rest all
come from `now()`, which is IST. Two tests pin the hour in IST, and
`docs/02-modules/notifications/schema.md` records why.

The Phase 4 session then verified the storage behaviour independently and wrote the
project-wide rule up in [`00-overview/conventions.md`](00-overview/conventions.md) with the
measured round trip, which is now the authoritative statement — **nothing already shipped
was broken by it**, because the round trip is self-consistent and the API's ISO fields
carry `+05:30`. The hazard is only the one hit here: converting before storing.

**`CLAUDE.md`'s Conventions table still says "Store UTC, display IST", which is not what
the application does.** Neither session edited it — it is the project owner's rules file.
It is the line this bug was written against, so it is worth either correcting or turning
into a deliberate decision to migrate.

### Deliberately not retried

A notification channel that fails is logged failed and the job **completes**. Letting the
driver's exception bubble would retry a send whose idempotency key is already claimed — it
could never deliver anything, and would only fill `failed_jobs` with work that cannot
succeed. A notification that did not arrive is diagnosed from its `notification_logs` row
and its `error` column.

### Still to wire — needs events this phase does not own

| Alert | Needs |
|---|---|
| `admin.payment.received` | a Payments event — blocked on Razorpay keys |

`slot.near_capacity`, `review.pending` and `contact.submitted` were wired 05-12-2026;
`stock.low` on 08-12-2026.

### Variant stock — the owner's schema decision, taken 08-12-2026

`product_variants.stock` now exists, which closes the last alert that was not waiting on
a third party. The decision the owner made, because it shaped the whole change:
**stock is tracked and decremented, never a gate on selling.**

- `unsignedInteger stock`, default `0`, beside the price on the variant — the thing that
  is actually bought and counted.
- The admin maintains it on the product's variants screen; a variant at or below
  `catalog.low_stock_threshold` (seeded at `5`) shows a "`n` left" pill.
- It comes down by the quantity sold when an order is **confirmed**
  (`DeductVariantStockAction`, called from `ConfirmOrderAction` in its transaction).
  Placing an order spends none and rejecting one spends none — rule 5 means only the step
  that turns a paid request into a sale touches the catalogue. Floored at zero, because
  stock does not gate selling and a variant can be sold past what was recorded.
- `FlagLowStockAction` is the single judge of a crossing, asked by both writers, so the
  threshold is read the same way for an admin edit and a confirmation. It fires
  `VariantStockLow` only on a **downward crossing** — being low is not news, *becoming*
  low is, or every order for a popular flower would mail operations again.
- `NotifyAdminStockLow` references the variant **plus the IST date**, so a variant
  restocked and sold down again another day is heard about again rather than skipped as a
  duplicate of the first alert.
- **Rule 5 is untouched.** Nothing refuses an order because this number is low or zero;
  the confirmation queue still decides real availability. A gating version was considered
  and rejected for exactly that reason — it would make the confirmation queue redundant.
- Deliberately **not** in the customer API: a count the client cannot rely on reads as a
  promise FLOREX has not made.

Not built, and not needed by any requirement yet: bulk stock import. The products sheet
exports `In stock` for the displayed variant but ignores it on import, the same as the
price columns, because a product row cannot say which variant a number belongs to. A
variant-level importer is the shape that would work if the owner asks for one.

18 tests over `tests/Feature/Catalog/VariantStockTest.php`, `ProductVariantAdminTest`
and `ModuleAdminAlertsTest`; full suite green at **842**.

`ProductAdminTest` was 273 lines and the stock tests took it to 325, over the 300-line
limit, so it was split by responsibility: the product record and its colour relation stay
in `ProductAdminTest` (91 lines), and variants — prices, defaults, stock, product-scoped
URLs — moved to `ProductVariantAdminTest` (250). The shared `product()` builder moved up
to `AdminTestCase` beside `queuedOrder()` rather than being copied into both.

Each is one `Event::listen` in `NotificationsServiceProvider` once its event exists. The
templates are already seeded and the recipients already resolve, so none of them needs
anything else from this module.

`notifications.admin_alert_emails` ships **empty**. Until an admin fills it in, no
operations alert is sent — a placeholder address would make an unattended confirmation
queue look attended, which is worse than sending none.

---

## Auth switched to an emailed one-time code (08-12-2026)

Owner's instruction: send the OTP to the customer's **email address**, and set the mail
credentials in the admin panel rather than in `.env`. Both are decisions, so both are in
the decision log: [D4 revised](00-overview/decisions.md) and the new D18.

- [x] `email_otps` table — hash, expiry, attempts, `consumed_at`, ip, `(email, id)` index
- [x] `SendEmailOtpAction` — cooldown, retire-then-issue, `random_int` digits, synchronous
      send, retires its own row if the mail fails so the cooldown does not punish the
      customer for FLOREX's failure
- [x] `VerifyEmailOtpAction` — constant-time compare, three distinct refusals, single use,
      **returns the verified address** as the only identity a caller may use
- [x] `FindOrCreateUserAction` reworked onto the address; a returning customer's name is
      no longer overwritten by the sign-in form
- [x] `OtpPolicy` — length, lifetime, cooldown and attempt cap read from the `otp`
      settings group and clamped on read
- [x] `EmailOtpMail` — subject and body from settings, `{code}` / `{minutes}` substituted
- [x] API: `POST /auth/otp/send`, `POST /auth/otp/verify` replace `POST /auth/firebase`;
      five new error codes, `OTP_THROTTLED` carrying `retry_after`
- [x] Storefront: address screen, code screen, `POST /login/resend` with a server-driven
      cooldown; both sign-in steps are now ordinary Blade forms
- [x] `PATCH /me` and the profile form: name + optional phone; **email is not editable**
- [x] Identity migration — `users.email` unique and required, `users.phone` nullable,
      `firebase_uid` dropped, addressless rows backfilled to `@no-email.invalid`
- [x] Deleted: `VerifiesFirebaseTokens`, `KreaitFirebaseVerifier`,
      `LocalFakeFirebaseVerifier`, `VerifiedFirebaseUser`, two exceptions,
      `FirebaseLoginRequest`, `FakeFirebaseVerifier`, `FIREBASE_LOCAL_FAKE`. Firebase is
      FCM-only now, and sign-in no longer waits on the client's Firebase credential

### Mail credentials as settings (D18)

- [x] `mail` settings group: mailer, host, port, encryption, username, password,
      from-address, from-name — seeded **empty on `log`**, so a fresh install mails nobody
- [x] Two new setting types: `password` (encrypted with the app key, masked everywhere,
      blank-on-save keeps the stored value, refused by the settings import) and `select`
      (a fixed option list, so a typo cannot break the mailer name)
- [x] `RuntimeMailConfig` pushes the saved values into the mail config at send time and
      discards the memoised mailer — correct on a long-lived queue worker too
- [x] **Send a test email** button on the Mail group, reporting the transport's own error
- [x] Both new seeders invalidate the cached settings map; the existing ones never did,
      which for the mail group would mean sign-in emails failing against credentials the
      screen says are saved

### Verified

- 864 tests green, 2,920 assertions. New: `MailSettingsTest` (9), `EmailOtpLoginTest` (8),
  `AuthTest` rewritten (17), `FindOrCreateUserTest` rewritten (9).
- Exercised against a running server over real HTTP, not only in tests: send → the code
  read out of `laravel.log` → verify → Sanctum token → `GET /me` → replay refused
  (`OTP_INVALID`) → immediate resend refused (`OTP_THROTTLED`, `retry_after: 41`).
- `ChannelDeliveryTest`'s isolation case now uses a missing **phone** rather than a missing
  email, because an email-less customer is no longer representable.

### Not done in this pass

- **Nothing is deployed.** `https://florex.turnkeyinfotech.live` still runs the phone-OTP
  build: `/login` asks for a mobile number and `POST /api/v1/auth/otp/send` answers 404.
  A deploy needs `php artisan migrate`, the two new seeders, and Settings > Mail filled in.

### Follow-up — a pinned sign-in code for local testing (08-12-2026)

Signing in on a developer machine meant reading the code out of `storage/logs/laravel.log`
on every attempt, because `MAIL_MAILER=log` is the only mailer configured until the SMTP
mailbox lands. `AUTH_TEST_SIGN_IN_CODE=123456` in `.env` now pins the code instead.

`Customers\Support\SignInCodeFactory` owns it, and two things keep it from becoming a way in:

- **It is refused outside `local`**, whatever `.env` says. A fixed code is a key to every
  account - whoever knows it signs in as any address, an admin's included. The environment
  is checked in the factory and *not* in `config/auth.php`, because a config cache built on
  a developer machine would otherwise carry the pin into production inside the cached file.
- **It is not a verification bypass.** The pinned code is hashed, stored and checked by the
  same path as a random one, so the attempt cap, the expiry, the cooldown and single use all
  still apply. `VerifyEmailOtpAction` was not touched.

The suite runs in `testing`, where the pin is refused, and `phpunit.xml` blanks the variable
as well. That is deliberate and was found the hard way: with the pin active in tests,
`AuthTest::test_a_resend_after_the_cooldown_retires_the_previous_code` passed a stale code
and still got a 201, because the retired code and the new one were the same string. A fixed
credential makes "the previous code stopped working" untestable.

Seven tests in `tests/Feature/Customers/PinnedSignInCodeTest.php`. Suite green at **871**.

### Corrected — the Flutter app is already on the emailed-code contract

This file claimed *"The Flutter app's auth layer (`phone_auth.dart`,
`AuthRepository.signIn`) still speaks the old contract."* That was stale:
`phone_auth.dart` does not exist, and `features/auth/data/auth_repository_impl.dart`
calls `/auth/otp/send` and `/auth/otp/verify`. Nothing is outstanding there.

---

## Blocked / waiting on client

| Item | Needed for | Status |
|---|---|---|
| Firebase project + service account JSON | FCM push only (no longer auth, D4) | `[!]` waiting — push degrades, sign-in unaffected |
| SMTP mailbox on the shop domain | Sign-in codes and order email | `[!]` waiting — set in Settings > Mail, `log` driver meanwhile |
| Razorpay API keys | Phase 2 payments | `[!]` waiting |
| DLT / TRAI SMS template registration | Phase 5 order SMS | `[!]` waiting — paperwork, has lead time |
| Flutter app design | App build (not backend) | `[!]` waiting — does not block the API |
| Real catalogue data (products, photos, prices) | Launch | `[!]` waiting — prototype demo data seeded meanwhile |

---

## Decision log changes

Any change to a locked decision must be recorded in
[`00-overview/decisions.md`](00-overview/decisions.md) and reflected in `CLAUDE.md`.

### Follow-up — pinned sign-in code on any server, no email (10-12-2026)

Real email is not set up yet, so `AUTH_TEST_SIGN_IN_CODE=123456` now works in every
environment except `testing` (staging/live servers included, web and app), and no email
is sent while it is set. A warning is logged each time it is used outside `local`.
**Blank `AUTH_TEST_SIGN_IN_CODE` before real customers use the shop** - while set, the
code signs in as any address.

### Follow-up — header menu spacing and icons (10-12-2026)

Header links now use the prototype `nav-link` class with proper spacing (the prototype's
override had zeroed the gap). Menu items gained an optional `icon` (`Content\Enums\MenuIcon`),
picked in Admin > Menus, drawn as a line SVG beside the link and returned by the menus API.
Migration `add_icon_to_menu_items_table` gives existing header links their icons.

### Follow-up — header account icon and dropdown (10-12-2026)

The header account action shows a line person icon. Signed in, it is a dropdown
(`components/storefront/account-menu`): name + email, the account pages and Sign out (POST).
The page list is shared with the account sidebar via `Customers\Support\AccountLinks`.

### Follow-up — separate Login and Sign up, web and app (10-12-2026)

D4 revised (see decisions.md). Login = email, then code only; Sign up = name + email, then
code. API `/auth/otp/verify` now requires `mode` (`login`/`signup`); new error
`ACCOUNT_NOT_FOUND` leaves the code live so the client asks for a name and retries as
sign-up. New: `CompleteSignInAction`, `SignInMode`, `AccountNotFoundException`,
`PendingSignIn`, `RegisterController`, `SignUpRequest`, `storefront/auth/register`.
Flutter: `/sign-up` route, `SignInScreen(mode:)`, `SignInMode` domain enum.

### Follow-up — service areas: city, state, all India (10-12-2026)

Admin > Delivery > Service areas: add a city (India Post district), a state or all of India,
each with its own optional charge; several can be on at once. Most specific rule wins: PIN
list > city > state > India. New tables `india_pincodes` (19,300 PINs, India Post / GODL) and
`service_areas`; `IndiaPincodesSeeder`; import/export in CSV/XLSX/XLS. Rule 2 reworded (D4b).
- **Paused the same day** at the owner's request: only the Nashik PIN list is served. Code kept,
  commented where wired in (search "SERVICE AREAS PAUSED"); its tests are skipped, plus one test
  proving an area changes nothing while paused.

### Order status and payment status separated (13-12-2026) - not deployed

Order status is fulfilment only; payment status is independent and gains `refund_pending`
and `partially_refunded`. Razorpay verification now confirms the order automatically.
Unpaid orders expire after `orders.payment_window_minutes` (15) via
`florex:orders:expire-unpaid` (needs the `schedule:run` cron). Cancel/reject set
`refund_pending`, never `refunded`. Migration `2026_12_13_120000_separate_order_and_payment_status`
plus the mapping command `florex:orders:separate-statuses` (`--dry-run` first, backup first).
Open: COD placement and its approval timeout; admin alert for auto-confirmed orders.

### Owner's requirements batch 1 (13-12-2026) - not deployed

- Public settings API serves an allow-list only (no mail, OTP, admin emails).
- Media library removed (`media` table dropped); per-module uploads through `ImageStore`,
  with preview, replace, remove, and file deletion only when unused.
- Products: short description, tax rate (default 0), main desktop (required) / main mobile
  image, desktop and mobile galleries, variant image, required MRP, automatic discount;
  products in a category with sub-categories must use a sub-category; SEO fields off the form.
- Guarded permanent delete for products, categories and banners.
- Banners: desktop + mobile image, optional redirect link, required display order; CSV is
  import-only and add-only.
- Stock: reserved at placement (`reserved_stock`), deducted at confirmation, released on
  reject/cancel/expiry; Out of Stock shown on web and in the API.
- Checkout: free-delivery threshold, minimum order, per-line tax (`ChargeRules`); COD with
  admin approval, 30-minute timeout, cash-collected; cancellation requests after processing;
  web checkout places orders (COD until Razorpay keys exist).
- Structured addresses (house, street, area, landmark, city, state, PIN) with serviceable PIN.
- Fixed sign-in code (AUTH_TEST_SIGN_IN_CODE) honoured only in local/development/dev/staging.
Open: Razorpay integration (keys), WhatsApp OTP/notifications, banner HTML design,
admin alert for auto-confirmed online orders, `npm run build` (gallery.js changed).

### Owner's payment decisions (14-12-2026) - not deployed

- No `pending_payment` order status: unpaid online orders are `awaiting_confirmation` +
  payment `pending` (API adds `is_awaiting_payment`; customers see the `pending_payment`
  label). They are excluded from the admin queue and cannot be admin-confirmed or
  customer-cancelled; they expire after the payment window.
- Late Razorpay payment on an expired order: payment recorded as paid, order stays expired,
  flagged on the admin order page and list; admin may request a Razorpay refund.
- COD cash collection writes a `payments` row (method `cash`); cancelling after collection
  creates a cash refund (`refunds.method = cash`) read as refund pending until an admin
  records amount, date and note (`processed_by`).
- Email alerts unchanged (owner: decide later).

### Admin panel and app changes (17-12-2026) - not pushed, not deployed

- Products, categories and colours: Active/Inactive toggle, edit and delete icons on each row
  (`x-admin.row-toggle`, `row-edit`, `row-delete`). Products keep Feature/Unfeature.
- Colours: edit page, palette instead of a hex field, guarded delete (`DeleteColourAction`).
- Category form reduced to name, sort order, image and the live toggle; a missing parent field
  leaves `parent_id` alone.
- Slugs hidden on admin screens (`DerivesSlug`): derived from the name, kept on rename, still
  in export files.
- Fixed: unticking On sale, Featured or Live in the product and category forms was not saved.
- Add button always on the right; Per page at the bottom beside the pagination.
- Suite: 946 tests, 939 passed, 7 skipped. Needs `php -d memory_limit=1G vendor/bin/phpunit`;
  it ran out of memory at 128 MB.
- Mobile app: the delivery PIN box was drawn 16 high beside a 39-high button (no vertical
  padding in the dense input theme); both are now 48, with a widget test.
- Sub-categories: own menu and screen below Categories, which now lists top-level categories
  only. Two levels; both imports refuse rows that would break them. Suite: 964 tests, 957
  passed, 7 skipped. When a category gains its first sub-category its products stay in the
  shop, but each must be given a sub-category before it can be saved; the screen counts them.
- Mobile app text sizes raised: body 15, input 16, smallest 11, with layouts adjusted. 197 app
  tests pass, at 360 and 430 wide. Not yet seen on a phone.
- Browser test of admin and website, on a copy of the local database. Passed: COD from order to
  cash refund, the 30 and 15 minute expiry, stock reserve/deduct/release, Out of Stock, free
  delivery, minimum order, tax, banners, guarded deletes, access control. Not covered: real
  Razorpay payments, native delete dialogs, product and category import, export contents, the
  status mapping command. Late payment and the production sign-in code rule: tests only.

- Admin lists: one shared table everywhere, now including the confirmation queue (search, sort
  and export added). The bottom bar has Per page, "Showing X to Y of Z" and page links. Fixed
  rows repeating between pages, sideways scrolling on phones and misaligned columns. Edit and
  delete are 32x32 icon buttons. Reviews intro removed; header-only cards have no empty strip.
- Product form: Category and Sub-category dropdowns. Sheets write a sub-category as
  "Roses / Red".
- Latest full runs: backend 1,087 tests, 0 failed, 7 skipped; app 234 passed.

Defects found by the browser test:
- [x] (fixed later, see "delivery charge and total follow" below) High: web checkout loops on "The total has changed" when the chosen address has a
  different delivery charge from the default one.
- [x] High: a failed variant save refills the product's own name, SKU and On sale fields, and
  Save product then stores them.
- [x] A new variant with On sale off is saved as on sale.
- [x] The product page does not show the short description, variant photos or mobile gallery.
- [x] COD wording: "not available" beside a working option, "have already paid" on the queue,
  "refunded" when rejecting an unpaid order.
- [x] (fixed later, same change) Checkout shows only the first error, in a banner rather than on the field.
- [x] A record can be renamed to a name already in use; a freed name is refused as taken.
- [x] (fixed later, coupon box added) The cart says to apply a coupon at checkout, but checkout has no coupon field.
- [x] Account pages scroll sideways at 390px.
- [x] Console error where no sidebar item is active; queue badge overlaps its label.
- [x] Free delivery threshold and minimum order are typed in paise, not rupees. Money settings
  and PIN code and area delivery charges are now typed in rupees; storage stays in paise.
  Sheets keep their units (settings in paise, all others in rupees) and say so in the heading;
  old headings still import.
- [x] Rejecting or cancelling a paid order says the refund is pending until it is recorded.
- [x] Two parents may each have a sub-category of the same name.

Found by reading the code:
- [x] The mobile app sent no `payment_method`, so the API created Razorpay orders nobody could
  pay. Done 17-12-2026: `POST /orders/quote` lists `payment_methods`, the app offers them and
  sends the choice, and `PlaceOrderAction` refuses an unavailable method before holding stock
  or a slot (`ONLINE_PAYMENT_UNAVAILABLE`, `COD_UNAVAILABLE`). Web, quote and placement share
  one rule, `Orders\Support\PaymentMethods`. A COD order skips the payment step; once
  processing starts the app sends a cancellation request. Not yet seen on a phone.

- Settings, menus, calendar and order messages show words instead of keys and codes
  (`SettingLabels`, `OrderStatusLabel`). To add settings missing on an existing database:
  `php artisan db:seed --class="Florex\Content\Database\Seeders\ContentSettingsSeeder" --force`.
- [x] The mobile app printed the raw `payment_status`. The API now sends `payment_status_label`
  and `payment_method_label` (`OrderPaymentLabel`); the app has a worded fallback.
- [x] 18-12-2026: `is_cancellable` was true for unpaid online orders and for orders past the
  cutoff, which the server then refused. The API flag, the website's cancel button and
  `CancelOrderAction` now share one rule, `Orders\Support\CustomerCancellationRule` (status,
  unpaid online order, cutoff). Tests: `OrderAccessTest`, `OrderCancelButtonTest`.
- [x] 18-12-2026: cart items carry `is_in_stock` (`stock - reserved_stock > 0`, as in the
  product API). No count is sent; no extra query (the variant is already loaded).

Deploy note: `florex:orders:separate-statuses` asks for a typed "yes". With
`--no-interaction` it changes nothing.

In progress:
- [x] Add one or more variants while creating a product (finished 18-12-2026): one Save stores
  product, variants and photos; two-column layout on Add and Edit (Edit photo card made two
  columns too), one column on phones. The earlier 500 was the missing views, now restored;
  Add and every Edit page on `florex_qa` render 200. Tests added in
  `CreateProductWithVariantsTest` (variant price error, edit in one save). Admin suite: 361
  tests, 354 passed, 0 failed, 0 errors, 7 skipped. Browser check by the owner still due.
- [ ] Website font sizes and design, account pages first
- [ ] Image uploads in `public/uploads` under 2 MB, larger photos reduced automatically
- [ ] Remaining admin amounts in rupees (PIN code and area charges), refund-pending wording,
  (sub-category name rule superseded: sub-categories removed 18-12-2026)
- [x] Standard address format everywhere, with a new district column (D19): website, app, admin,
  order emails, orders export and FLOREX's own address. Not yet checked on a phone.
- [x] Coupon box on the website checkout
- [x] Website checkout: the delivery charge and total follow the chosen address, and every
  problem is shown on its own field
- [ ] Phone test: booking flow, design, Cash on Delivery and the new address form

Before going live:
- [ ] Back up the database.
- [ ] `php artisan migrate` (11 were pending on the local `florex` database, plus four for the
  standard address: `2026_12_17_200000` to `200300`). Orders cannot be placed until `orders.district` exists.
- [ ] The same `migrate` runs `2026_12_18_120000_add_avatar_to_users` (customer profile photo).
- [ ] The same `migrate` runs `2026_12_17_210000_stop_timestamps_rewriting_themselves`. Without it, one
  wrong sign-in code makes the correct code expire.
- [ ] The same `migrate` runs `2026_12_18_130000_flatten_categories`: products in a sub-category move to
  its main category, offers and homepage sections that chose one follow, the sub-categories are
  deleted and `categories.parent_id` dropped. One-way (down() only re-adds an empty column), so back
  up first. If two category names clash it prints a warning and skips the unique name index.
- [ ] The same `migrate` runs `2026_12_18_140000_drop_max_discount_from_coupons`: coupons lose their
  maximum-discount cap (FLOREX10's ₹250 cap goes). down() re-adds the column empty, not the old caps.
- [ ] The same `migrate` runs `2026_12_18_150000_create_product_variant_images_table`: each variant's
  photo moves to `product_variant_images` as its first photo and `product_variants.image` is dropped.
  down() copies the first photo back (any 2nd to 5th are lost). Deploy `public/admin/js/variant-photos.js`.
- [ ] The same `migrate` runs `2026_12_18_160000_add_available_dates_to_delivery_slots_table`: nullable
  `delivery_slots.available_from` / `available_until` (existing slots keep running every day) and
  `sort_order` reset to each slot's start time in minutes. down() drops the two columns.
- [ ] The same `migrate` runs `2026_12_18_170000_move_banners_into_home_sections`: each banner slider
  section takes the banners it showed (its named ones in order, or every live banner when it named
  none), with images, text and link; a banner shown by two sliders is copied. Banners no slider
  showed (off, expired, not yet started) are deleted (their files stay on disk); `starts_at`,
  `ends_at`, `is_active` are dropped; `autoplay_seconds` becomes `seconds_per_slide` (0 -> 5,
  clamped 2-30). down() restores the columns empty and `banner_ids`, not the dropped rows.
- [ ] The same `migrate` runs `2026_12_18_170100_remove_usp_badges_home_sections`: deletes the
  "Why-us badges" homepage sections. One-way. Deploy `public/admin/js/home-banners.js`.
- [ ] The same `migrate` runs `2026_12_18_180000_merge_contact_details_into_company_profile`: the
  phone, email, WhatsApp and address settings move to the `brand` group (Company profile; keys and
  values unchanged) and `contact.map_embed` is deleted. down() moves them back and re-adds the key empty.
- [ ] The same `migrate` runs `2026_12_18_200000_add_unit_to_variants_and_order_items`: adds
  `product_variants.unit` and `order_items.unit` (string, default `piece`); every existing variant and
  order line becomes piece. down() drops both columns.
- [ ] `php artisan db:seed --class="Florex\Delivery\Database\Seeders\IndiaPincodesSeeder" --force`,
  so district and state fill in from the PIN.
- [ ] Owner: in Settings > Company profile, fill in the phone and FLOREX's area, city, district,
  state and PIN code (landmark optional), and shorten the Address line so the city is not shown
  twice. These are required there, so the page cannot be saved until they are filled.
- [ ] `php artisan florex:orders:separate-statuses --dry-run`, then without it, typing "yes".
- [ ] `npm run build`, then deploy all of `public/build` and `public/admin`, and run
  `php artisan optimize:clear`.
- [ ] Optional: the settings seeder above, only after the new code is deployed and migrated. On
  the old code it overwrites edited settings.
- [ ] Reload any open settings page before saving: an amount typed as paise on an old page
  would now be read as rupees.
- [ ] The `schedule:run` cron, or unpaid and unapproved orders never expire.
- [ ] Enter stock: every variant in the local data has 0 after migrating, so the whole shop
  shows Out of Stock.
- [ ] Deploy the server first, then release the new app straight away. Old app versions send no payment
  method and will be refused at checkout.

### 18-12-2026 - not deployed
- [x] Delivery > Slots: Add / Edit form is Dates From - To (dd-mm-yyyy with a calendar button, optional,
  empty = every day; To on or after From; From not in the past when adding), Time From - To and
  Capacity. Label ("9 AM - 12 PM") and order are made from the times; new slots are Active. Rows have
  the Active / Inactive switch, edit and delete (refused while an order uses the slot - "switch it off
  instead"); the inline capacity form and Close / Reopen button are gone. A slot is offered at web
  checkout and `GET /api/v1/delivery/dates|slots` only on dates inside its range, and placement outside
  it is refused (`SLOT_UNAVAILABLE`). Import / export add `Available from`, `Available until` (Order
  column dropped; Label ignored on import). Migration
  `2026_12_18_160000_add_available_dates_to_delivery_slots_table`. Tests: `SlotDateRangeAdminTest` (11),
  `CheckoutSlotDateRangeTest` (3), `SlotDateRangeApiTest` (4).
- [x] Variant photos: up to 5 per variant (`product_variant_images`, migration
  `2026_12_18_150000_create_product_variant_images_table`, old `image` moved in as the first photo).
  Admin Add/Edit product: several at once with previews, saved ones with move arrows and remove (x),
  limit refused in the browser, the form request and `SyncVariantPhotosAction`. Product page: picking
  a variant swaps the gallery to its photos (server-rendered `<template data-gallery-for>`,
  `variant-gallery.js`), the option tile shows its first photo. API variants keep `image` and add
  `images`. Not in the product sheets. Tests: `VariantPhotosTest` (12), `VariantImagesMigrationTest` (2),
  `VariantImagesApiTest` (2), `ProductPagePhotosTest` (+2). Not browser-tested yet.
- [x] Coupons list: each row has the Active / Inactive switch and a delete icon, like Products.
  `DeleteCouponAction` refuses a coupon any order has used (redemptions or `orders.coupon_id`) and
  says to switch it off instead. Tests: `CouponRowActionsTest`.
- [x] Offers list: each row has the Active / Inactive switch, edit icon and delete icon, like
  Coupons. `DeleteOfferAction` refuses an offer a menu item, banner or homepage section links to
  (`/offers/{slug}`) and says to switch it off; otherwise deletes it and its unused banner. Status
  filter / export read Active / Inactive / Expired. Tests: `OfferRowActionsTest`.
- [x] Delivery > PIN codes: the add form's "Delivering now" switch is gone (a new PIN is active;
  `SavePincodeAction` defaults it, the importer keeps its Status column). Rows have the Active /
  Inactive switch, edit icon and delete icon instead of "Stop delivering" and the inline area / charge
  form. New edit page `GET /admin/delivery/pincodes/{id}/edit` (two columns, PIN / area / charge);
  changing the PIN is refused while an order or saved address uses it. `DELETE
  /admin/delivery/pincodes/{id}` via `DeletePincodeAction` refuses a PIN used on orders or saved
  addresses (`PincodeAdminRepository::isInUse`, matched by value) and says to switch it off.
  Tests: `PincodeRowActionsTest` (10).
- [x] Add / Edit coupon and Add / Edit offer forms are two columns (`col-md-6`), one on phones.
  Tests: `PromotionFormColumnsTest`.
- [x] Add / Edit offer: products are chosen in a picker, not typed. The "Product SKUs" box is gone.
  Livewire `Offers\Http\Livewire\Admin\OfferProductPicker` (no new package): a searchable Categories
  multi-select and a searchable Products multi-select (name, SKU as small text; the chosen
  categories' products, or all; first 50, "refine your search"), chosen items as removable chips.
  Hidden `category_ids[]` / `product_ids[]` post with the form; `OfferRequest` checks every id
  exists. Old input and messages survive a failed save; existing offers load their saved products
  and categories. New read-only `CategoryPickerRepository` / `ProductPickerRepository` (Catalog).
  The sheet import/export still uses SKUs. Tests: `OfferProductPickerTest` (10).
- [x] Coupon form: Type is "Percent discount" / "Fixed amount discount", one Discount field (1-100
  percent, or rupees above 0), help text follows the type. The maximum-discount cap is removed
  everywhere (form, request, import/export, list, discount maths) and its column dropped by
  `2026_12_18_140000_drop_max_discount_from_coupons`; old sheets with the column still import.
  Tests: `CouponDiscountFieldTest`.
- [x] Sub-categories removed (owner: products are already filtered by colour). Categories are one
  flat level with names unique across all of them. Gone: the Sub-categories menu, screen, routes,
  import and export, the product form's Sub-category dropdown and its "must choose a sub-category"
  rule, "Roses / Red" paths in product import/export and pickers, parent/children in the model, the
  menu cache and the category page (which no longer includes children's products). Old product
  sheets saying "Roses / Red" still import, into Roses; an old category sheet's Parent column is
  ignored. `GET /categories` still sends `children: []` because the app reads that key. Data moved by
  `2026_12_18_130000_flatten_categories` (see Before going live). The menu cache key was renamed so
  a cache warmed before the change is never read.
- [x] Product page: choosing a variant now changes the headline price. Each variant's price is
  rendered by the server (`DisplayPrice::forVariant`) into a `<template>`; `variant-price.js`
  only swaps it in.
- [x] Web checkout: the preferred delivery date is a month calendar (`Orders\Support\DeliveryCalendar`)
  instead of a dropdown. Only bookable dates are buttons; arrows move between months that have
  bookable dates. Browser-tested: COD order FX10015 placed on `florex_qa`.
- [x] Customer profile photo. `POST` / `DELETE /api/v1/me/avatar` (multipart `photo`, JPG/PNG/WebP
  under 2 MB, throttled 10 / min per customer); `avatar_url` on every user resource; the website
  account sidebar shows the photo instead of the initials. New column `users.avatar`
  (`2026_12_18_120000_add_avatar_to_users`). Tests: `AvatarEndpointsTest` (11), `AccountAvatarTest` (2).

### Security fixes (18-12-2026) - not deployed
- [x] **M1** Disabling a customer now also deletes their `sessions` rows (`Customers\Repositories\SessionRepository`)
  and rotates `remember_token`, as well as revoking Sanctum tokens. New web middleware
  `Customers\Http\Middleware\LogOutDisabledCustomer` signs out any `web` customer whose `is_active` is
  false at their next request, with a flash message (the admin session in the same browser is kept).
  Tests: `Security\DisabledCustomerSignOutTest`.
- [x] **M2** Sign-in code attempts are claimed atomically before the hash check
  (`EmailOtpRepository::claimAttempt`: `UPDATE ... attempts + 1 WHERE attempts < max AND consumed_at IS NULL`),
  and consuming is conditional on `consumed_at IS NULL` with the row count checked; `CompleteSignInAction`
  consumes inside the sign-in transaction. Tests: `Security\SignInCodeAttemptRaceTest`.
- [x] **M3** `throttle:checkout` (5 / min per customer) on `POST /checkout` and `POST /api/v1/orders`.
  Open-order cap: setting `orders.max_open_per_customer` (default 3, 0 = off; seeded and added by
  `2026_12_18_120000_add_max_open_orders_setting`), enforced by `Orders\Support\OpenOrderLimit` in
  `PlaceOrderAction`; refusal `TOO_MANY_OPEN_ORDERS`. Tests: `Security\OrderPlacementLimitsTest`.
- [x] **M4** Online payment needs `RAZORPAY_ENABLED=true` (`services.razorpay.enabled`, default false)
  as well as the keys (`RazorpayConfig::isConfigured`).
- [x] **L1** Admin login: a second limit, 20 / hour per email, beside the 5 / 5 min email + IP one.
- [x] **L2** `.env.example`: `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`.
- [x] **L3** A push token registered by a different customer is no longer moved silently: the old
  row is deleted, a fresh one inserted for the new owner, and a warning logged (both user ids and a
  token fingerprint). Refusing would break a phone that changed hands; pushes only reach the device
  holding the token, so a replayed token gains the caller nothing.
- [x] **L4** `SafeLink` refuses backslashes, whitespace and control characters (`/\evil.com`, `/<tab>/evil.com`).
- [x] **L5** `SpreadsheetReader` checks every sheet's row count with `listWorksheetInfo()` before `load()`.
- [x] **L6** Content-Security-Policy on every response (`App\Support\Http\ContentSecurityPolicy`; see
  security-checklist.md). `TRUSTED_PROXIES` env (`app.trusted_proxies`, empty = trust nobody).
- [x] **L7** Admin searches escape `%` and `_` (`App\Support\Database\LikeSearch`) in `SimpleTableSource`
  and the coupon and offer lists. **Not done:** the Catalog repositories (`ProductAdminRepository`,
  `CategoryRepository`, `ColourRepository`, `AppliesProductFilters`) - left for the Catalog work in progress.
  Tests (L1/L4/L5/L7): `Security\InputHardeningTest`; (L3/L6): `Security\HeadersAndDevicesTest`.

Before going live (security):
- [ ] `php artisan migrate` runs `2026_12_18_120000_add_max_open_orders_setting`.
- [ ] Production `.env`: `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true` (existing sessions are
  dropped once - everyone signs in again), `RAZORPAY_ENABLED=false` until Razorpay is built,
  `TRUSTED_PROXIES` only if behind a proxy. Then `php artisan config:cache`.
- [ ] Open the site and the admin panel once in a browser and check the console for CSP violations.

### Order list filters for the app's "My order" tab (18-12-2026) - not deployed
- [x] `GET /api/v1/orders?status=active|past&q=...` (`Orders\Http\Requests\ListOrdersRequest` ->
  `ListCustomerOrdersAction` -> new `Orders\Repositories\CustomerOrderListRepository`, which took over
  `OrderRepository::paginateForUser`). Active is `OrderStatus::activeValues()` / `isActive()` (the
  `inProgressStatuses()` set); past is everything else. `q` is a partial order-number match escaped with
  `LikeSearch`. An unknown `status` is a 422 field error. No parameters: unchanged.
- [x] Each listed order now also carries `is_active`, `delivery_slot_label`, `items`, `timeline` and
  `latest_update`, all eager-loaded (query count constant in the number of orders). The timeline row is
  `OrderTimelineEntryResource`, shared with `/orders/{orderNumber}/tracking`.
  Tests: `Api\Orders\OrderListFilterTest` (9).

### Homepage: banners merged into the slider section, why-us badges removed (18-12-2026) - not deployed
- [x] Content > Banners menu, screen, routes, `BannerController`, `BannersTable`, `BannerRequest`,
  `BannerImporter`, `SaveBannerAction`, `DeleteBannerAction` removed. Banners are uploaded on the
  banner slider section's form (several at once, preview, remove, reorder, max 10, "choose again"),
  owned via `banners.home_section_id` (`SyncSectionBannersAction`, `HomeSectionBannerRules`).
  Seconds per slide 2-30 (default 5) drives storefront autoplay (paused for reduced motion, hover
  and focus) and `config.seconds_per_slide` in the API. API slide fields unchanged for the app.
- [x] Section form in two columns, no Order field (new sections go last; up / down arrows on the
  list, `MoveHomeSectionAction`). Rows: standard Active / Inactive switch, edit and delete icons
  (`DeleteHomeSectionAction` removes its banner files unless another record uses them).
- [x] Category tiles: checkboxes, current home categories pre-ticked in order (`CategoryChoices`).
- [x] "Why-us badges" section type removed (enum case, form kind, partial, `PaymentWording::resolveBadges`,
  seeder). Tests: `HomeSectionBannersTest` (12), `HomeSectionRowActionsTest` (7),
  `HomeSectionCategoryChoicesTest` (4), `MoveBannersIntoSectionsMigrationTest` (2), `HomeSliderClientsTest` (4).

### Homepage: product carousel picker, FAQs merged into the FAQ block (18-12-2026) - not deployed
- [x] Product carousel: SKU box removed; the offer form's picker generalised into
  `Catalog\Http\Livewire\Admin\CatalogPicker` (views moved to `admin/pickers/catalog/`),
  subclassed by `OfferProductPicker` (unchanged behaviour) and `Content\...\HomeCarouselPicker`.
  Config keeps `selection`, `category_ids`, `product_ids`; old `product_skus` configs open pre-selected.
- [x] Content > FAQs menu and screen removed; the FAQ block section form edits the FAQ list
  (question, group, answer, active, add / remove / reorder) via `SyncFaqsAction`. The `faqs`
  table stays the single source for /faq, `GET /api/v1/content/faqs` and the home block - no
  migration. Deploy `public/admin/js/home-faqs.js`.
  Tests: `HomeCarouselPickerTest` (7), `HomeFaqSectionTest` (6).

### Browser QA fixes (18-12-2026) - not deployed
- [x] Variant with exactly 5 photos saves: the `photos[]` count ignores the empty placeholder
  (`ValidatesVariantPhotos`); 5 kept + 1 new is still refused. Colours stay ticked after a refused
  product save (the view's `map('intval')` passed the array key as intval's base). Tests:
  `VariantPhotosTest` (+1), `ProductAdminTest` (+1).
- [x] Product page: the SKU follows the chosen variant (server-rendered `template[data-sku-for]`,
  swapped by `variant-price.js`); the PIN check carries a hidden `variant` and reopens on it (in
  stock only). Tab title adds " | FLOREX" only when the title does not name the brand
  (`App\Support\Html\PageTitle`). Tests: `ProductPageVariantSkuTest` (4), `PageTitleTest` (2).
- [x] Web profile photo: upload / replace / remove on /account/profile (`Web\AvatarController`,
  same `UpdateAvatarRequest` and Customers Actions as the API, `throttle:avatar`); photo in the
  header account menu. Test: `WebProfilePhotoTest` (4).
- [x] Sign-out signs out only its own guard (customer `web`, admin `admin`): the session is shared,
  so no `invalidate()`; the session id and CSRF token are renewed instead. Test:
  `SignOutKeepsTheOtherGuardTest` (2).
- [x] Explanatory sub-headings removed (coupon, slots, slot edit, PIN edit, product Photos card,
  Cancel order card, Confirmation queue now shows only the count, every import card).
- [x] Every admin `<form>` has `novalidate`. Test: `AdminFormsAreNotBrowserValidatedTest` (2).
- [x] Header nav: only the link whose path is the page is active (`Content\Support\ActiveMenuItem`).
  Test: `CategoriesMenuLinkTest` (3).
- [x] Exports are named `florex-<list>-dd-mm-yyyy.<ext>`, e.g. `florex-products-18-12-2026.csv`.
- [x] Slot labels: the seeder uses `SlotTimes::label` and is keyed on the times. Test: `SlotLabelsTest` (2).
- [x] New (unsaved) photos in any multi-photo input get remove and move left / right
  (`public/admin/js/new-photos.js`, fed by an event from `image-upload.js`). Test: `NewPhotoControlsTest` (2).

Before going live (add to the list above):
- [ ] The same `migrate` runs `2026_12_18_190000_point_categories_menu_links_at_categories`: menu
  rows labelled "Categories" still on `/shop` move to `/categories`. One-way.
- [ ] The same `migrate` runs `2026_12_18_190100_relabel_delivery_slots_from_their_times`: every
  slot's label is rebuilt from its times ("9 AM - 12 PM"). One-way.
- [ ] Deploy `public/admin/js/new-photos.js`, `public/admin/js/image-upload.js` and `public/build`.

### Content > Settings as a sidebar sub-menu (18-12-2026) - not deployed
- [x] Sidebar "Settings" opens a Cuba sub-menu (arrow, `sidebar-submenu`), one item per visible
  group plus "Import and export"; the open group is highlighted. The row of group buttons is gone;
  `/admin/content/settings` redirects to the first group. Import / export moved to
  `/admin/content/settings/import-export` (`admin.content.settings.sheet`), linked from every group page.
  Generic: a nav item may name a `children` class (`Admin\Contracts\NavChildren`); Settings uses
  `Content\Support\SettingsNavChildren`.
- [x] "Brand" is now **Company profile**: brand fields, then phone, email, WhatsApp and the business
  address in the standard format (Address, Area/Locality, City/Village, Landmark, District, State,
  PIN code). Two columns; brand name, phone, email, address, city, district, state and PIN are
  required (red asterisk, per-field messages); phone / WhatsApp are checked as phone numbers.
  Keys stay `contact.*` (footer, contact page, API and app read them unchanged). Removed:
  `contact.map_embed` (nothing read it). Kept but hidden: `contact.delivery_area` (contact page) and
  `contact.topics` (contact form, web + API + app).
- [x] Hidden groups, one list in `SettingLabels::HIDDEN`: Cart, Checkout, Contact (the rest of it),
  Delivery, Orders, Search engines, Shop page, Alerts and reminders. Their URLs match no route (404),
  they are left out of the sidebar, the settings list / export, and the import refuses their keys;
  their values and defaults still work. Remove a group from the list to bring it back.
- [x] Tests: `SettingsMenuTest` (10); `MoneySettingsTest`, `SiteBuilderAdminTest`,
  `DeliveryChargeInRupeesTest`, `ReadableTextTest` moved off the hidden groups.

### Customer review form on the website + review state in the API (18-12-2026) - not deployed
- [x] Product page "Write a review" (`#write-review`, inside `components/product/reviews`):
  class component `Catalog\View\Components\ReviewForm` - guest sign-in link
  (`GET /product/{slug}/review`, `auth`, returns to the form), radio-star rating (required,
  keyboard-usable), optional review text, thank-you after submit, "You reviewed this product.
  It is waiting for approval / published / was not published" instead of the form.
- [x] `POST /product/{slug}/reviews` (`product.review.store`, `auth`, `throttle:review`, CSRF):
  `Web\ReviewController` -> `SubmitReviewAction` (same Action as the API). `Web\StoreReviewRequest`
  extends the API's `SubmitReviewRequest` (same rules and messages). Duplicate -> friendly notice.
- [x] New `review` limiter (5 a minute per customer) on the web and API review writes.
- [x] Account order details: a delivered order's items show "Write a review" (to
  `product#write-review`) or "Reviewed" (`GetOwnReviewStatusesAction`).
- [x] Copy is admin-editable: settings group `reviews` (Settings > Product reviews), seeded from
  `Catalog\Support\ReviewCopy::DEFAULTS`, which is also the fallback when a row is missing.
- [x] API: `GET /products/{slug}` adds `my_review_status` (null for guests; pending / approved /
  rejected for the signed-in caller, never cached). Order items add `product_slug` and
  `is_reviewed` (one reviews query per request via scoped `Orders\Support\ReviewedProducts`;
  order details/cancel/place now eager-load `items.variant.product`).
- Tests: `ReviewFormTest` (12), `OrderReviewLinkTest` (3), `Api\ReviewStateEndpointsTest` (5).

Before going live: re-run `ContentSettingsSeeder` (adds the `reviews.*` rows; defaults show
until then) and deploy `public/build`.

### Order admin actions in popups + payment status column (18-12-2026) - not deployed
- [x] Confirmation queue: Confirm opens a small popup ("Confirm order FX...? Stock will be deducted
  ..."); only the popup's Confirm submits. Reject opens a popup with the required reason; a failed
  submit reopens it with the message inline. Bootstrap modals, one per action per page
  (`components/admin/modal-form`, `admin/orders/modals/{queue,actions}`), filled from the opener's
  data attributes by `public/admin/js/order-actions.js` (focus on open, focus back on close, Escape).
- [x] All orders: Action column - eye icon to the order page and a three-dots menu
  (`admin/orders/partials/action-menu`) with only what the order's state allows
  (`Orders\Support\OrderAdminMenu`): Mark <next fulfilment step>, Cancel this order (reason popup) or
  Approve / Decline a customer's cancellation request, Cash collected, Record cash refund (amount,
  date, note), Refund late payment. Hidden for admins without `orders.fulfil` / `orders.confirm`.
- [x] All orders: separate Payment status column (coloured badge, sortable), Payment status filter
  (`filters[payment]`), and Payment status / Payment method in the CSV / XLSX / XLS export.
- [x] Order page: the Fulfilment / Cancel / Cash on delivery / Cash refund / Late payment cards are
  gone; the same actions sit in one Actions menu top right (same popups). Two columns: items with
  totals and the status history left; customer, delivery address, delivery slot and payment
  (method, status, payments and refunds) right. Notices (rejected, cancellation requested, late
  payment) stay as alerts.
- [x] Same routes, Form Requests and Actions; no new routes. Tests: `OrderActionMenuTest` (10);
  `ActionColumnHeaderTest` now includes All orders; `ConfirmationQueueTest` updated for the popup.

### Variant unit - "₹500 / bundle" (18-12-2026) - not deployed
- [x] Owner decision: a variant's price and stock count **one unit** of it; the admin picks the unit
  per variant (`Catalog\Enums\VariantUnit`: piece, bundle, kg, dozen, pack, bunch; default piece).
  Migration `2026_12_18_200000_add_unit_to_variants_and_order_items` (`product_variants.unit`,
  `order_items.unit`, old rows piece).
- [x] Admin product form: required Unit select in each variant box (red asterisk, per-field
  messages), beside MRP; Selling price and the "% off" hint on the next line. Products table price
  cell shows "/ bundle". Products sheet: Unit column (export: the quoted variant's unit; import: key
  or label, any case, blank = piece, onto the quoted variant via `SetDisplayVariantUnitAction`; a
  sheet without the column changes no unit).
- [x] Storefront: "₹500 / bundle" on the product headline, its variant-swap templates and option
  tiles, product cards, search results, wishlist, cart lines, checkout summary and the customer's
  order page (order lines use their own snapshot); cart and checkout lines and order lines count
  "2 bundles" / "3 kg". Styles in `page-extensions.css` (`.price-unit`, `.cart-line-qty`).
- [x] API: `unit`, `unit_label`, `unit_label_plural` on product variants, product, cards, cart line
  `variant` and order items; order items snapshot the unit at placement (`PricedLine`). See
  `03-api/endpoints.md`.
- [x] Tests: `VariantUnitAdminTest` (10), `VariantUnitApiTest` (3), `VariantUnitStorefrontTest` (4);
  existing product-form tests post a unit.
- [ ] Later: show the unit on the admin order page and order lists (`admin/orders/show.blade.php` was
  being reworked in parallel, so it was left alone). No email or invoice lists unit prices today.

Before going live: the migrate line above, `npm run build`, deploy `public/build`.

### Banner-wise text and button on the banner slider form (18-12-2026) - not deployed
- [x] Each banner card on the slider form edits its own Title, Subtitle, Button text and where the button
  goes: a product (searchable by name or SKU), a category (searchable) or another page (SafeLink path or
  https URL). Prefilled from the saved row (a product / category page link shows picked); text and
  destination required together; old input returns to the right card, new uploads included.
- [x] Saved by `SyncSectionBannersAction` with each row in the posted order; picked items stored as their
  page path in `cta_link` (storefront and API unchanged). No schema change, no build needed.
- [x] Tests: `HomeSectionBannerTextTest` (11). Checked in the browser on local QA (link restored).


### New orders on the dashboard; confirmation queue removed (18-12-2026) - not deployed
- [x] Owner decision: no confirmation queue. A new order shows on the dashboard's **New orders**
  card and on All orders; it is confirmed or cancelled from the card and then leaves it.
  No admin Reject - saying no is **Cancel order** with a reason (`CancelOrderAction`).
- [x] Removed: sidebar item "Confirmation queue", `/admin/orders/confirmation-queue` (now 404),
  `ConfirmationQueueController` (confirm kept as `ConfirmOrderController`, same URL
  `POST /admin/orders/{id}/confirm`), `ConfirmationQueueTable` + `ConfirmationQueueRepository`,
  its views, the reject route `POST /admin/orders/{id}/reject`, `RejectOrderRequest` and the
  reject popup. `RejectOrderAction` stays for the COD auto-reject (`orders.cod_approval_minutes`).
- [x] Dashboard: New orders card (`dashboard/new-orders`, `ListNewOrdersAction`): COD or paid
  online awaiting confirmation, newest first, 10 shown + View all (All orders filtered awaiting
  confirmation); order link, placed, delivery date + slot, recipient + phone, items, total +
  method; Confirm order / Cancel order popups for `orders.confirm`. Greeting "N new orders are
  waiting" + New orders button, first stat card, and the sidebar Dashboard badge point at it.
- [x] Admin alert email copy now says "confirm or cancel it under New orders on the admin
  dashboard" (seeded template copy; an installed site gets it when `NotificationTemplateSeeder`
  is re-run, or the admin edits the template).
- [x] Tests: `NewOrdersDashboardTest` (11) replaces `ConfirmationQueueTest`; queue/reject tests
  moved to the dashboard and cancel. Full suite green (1360 tests, 7 skipped). No SCSS change.

### Mobile image per banner on the banner slider form (18-12-2026) - not deployed
- [x] Each banner card (saved and new) has "Mobile image (optional)": small preview, file input,
  hint "Portrait, best at 800 × 1000 px", and "Remove mobile image" on a saved one. Posted inside
  the card (`banner_text[id][mobile_image|remove_mobile_image]`, `new_banner_text[n][mobile_image]`),
  validated like the desktop image (`ImageStore::rules`, `HomeSectionBannerMobileRules`); a mobile
  image on a new card with no banner image is refused. After a refused save each card asks
  "Please choose this mobile image again." (`mobile_photos_again` flash).
- [x] Saved by `SyncSectionBannersAction` (`BannerMobileImages`): store, replace (old file deleted
  through ImageStore after commit) or remove, banner order kept. Storefront `<source>` and API
  `mobile_image` (full URL, desktop image when none) were already in place - unchanged.
  No schema change, no build needed; deploy `public/admin/js/home-banners.js`, `home-banner-cards.js`.
- [x] Tests: `HomeSectionBannerMobileTest` (6). Checked in the browser on local QA (uploaded, shown
  at phone width, removed again).

## Scope document work (24-12-2026) - branch `scope-dec-2026`, pushed to `main` 29-12-2026, not deployed

**Points 11 to 28 were tested on 29-12-2026** (suite, website, admin, messages, app on the emulator). What was and was not covered:
[NEXT-SESSION.md](NEXT-SESSION.md), part B. "Not tested" in a point below is from the day it was built.

Building what `FLOREX_Detailed_Functional_Technical_Scope.docx` asks for and the project lacked.
Owner's decisions: customer approval yes; prepaid Razorpay only, no COD; WhatsApp OTP login; one
level of categories.

- [x] **1. WhatsApp login (D20).** Mobile number + code on WhatsApp, on web and API; sign-up asks
  name, email, customer type, business name, GSTIN. Settings > WhatsApp has the service address,
  API key and QR code. Order updates also go on WhatsApp. Migrations `2026_12_24_100000`, `100100`.
  Fixed: a code that could not be sent started the resend wait. Suite: 1377 tests, 1370 passed,
  0 failed, 7 skipped. Not tested with a real WhatsApp number. The app still signs in by email
  until its own change lands.
- [x] **2. Customer approval and hidden prices (D21).** Approve, reject, ask for information, suspend,
  reactivate, with history and messages to the customer; admin alert for each new sign-up. No price in
  any page, API answer or price sort for anyone not approved; cart, coupon, checkout and orders check
  again on their own. Existing customers stay approved. Migrations `2026_12_24_110000`, `110100`.
  Suite: 1391 tests, 1384 passed, 0 failed, 7 skipped.

Checked on 24-12-2026: the whole scope document against the code (read only, nothing run). Everything
below is what was missing. Numbers in brackets are the document's sections.

**In progress**
- [x] **3. COD removed** from website, admin, API and app (branch `remove-cod`, backend `591a3d7`, app `1a6edc7`).
  Old COD orders still open. New orders on the dashboard and its email now work for paid orders. Migration
  `2026_12_24_180000`. Backend 1383 tests, 0 failed; app 389 passed. Before deploying: switch COD off on the
  live site and wait 30 minutes, or COD orders waiting for approval stay stuck holding stock and a slot.
- [~] **4. Razorpay code** (merged into local `scope-dec-2026` in both projects, not pushed). Backend and website done (`965a720`, `7b1fad2`): create, verify,
  webhook, Pay now, refunds, reconciliation; 1437 tests, 0 failed; never run against the real Razorpay.
  Bypass (D23): `RAZORPAY_BYPASS=true` in `.env` marks orders paid as test, no money taken; ignored with a live
  key; must be `false` for real customers. App flow done (`62aead3`) and the Razorpay window too (app `d42dcd1`,
  `razorpay_flutter` 1.4.7, 541 tests passed, debug APK built, merged into local `scope-dec-2026`), run only against a
  faked window. Real keys needed for the final test on a phone. Known limit:
  test orders count in the sales figures. (A payment on a cancelled order can be refunded in admin since point 13.)

**App, needed before the new server goes live** (3, 17)
- [x] 5. WhatsApp login, full sign-up and profile in the app (app `ce99606`, merged into local `scope-dec-2026`).
- [x] 6. Approval in the app (`ce99606`, `8f52d30`): status screen, prices and buying hidden until approved, nothing
  of the last customer shown after sign-out, guest cart sends to sign-in. App: 510 tests passed, analyze clean.
  Not tested on a phone, against a running backend or with a real WhatsApp message.

**Bugs and gaps found on the way**
- [x] 7. Website sort (25-12-2026): all 6 options work on the website and the API, in the spelling already
  saved in live databases too, so there is no migration. Price sorts are neither shown to nor usable by
  guests and customers not approved.
- [x] 8. Staff alert emails (25-12-2026): editable in Settings > Alerts and reminders, each address checked.
  Still empty: the owner must type the address, or no alert is sent.
- [x] 9. Settings shown again (25-12-2026): notice days, booking window, delivery charge, free delivery (Delivery);
  payment hold, minimum order, cancellation cut-off (Orders); default SEO (Search engines). Each is read by
  the code. Only these keys show (`SettingVisibility`); the rest of each group stays hidden.
- [x] 10. After sign-in each role opens a page it may open (25-12-2026; content editor: Homepage), as do `/admin` and
  the logo. Menus is back in the sidebar under Content.
  Points 7 to 10: branch `fix-sort-alerts-settings`; suite 1467 tests, 1460 passed, 0 failed, 7 skipped.

**Admin and operations**
- [~] 11. Delivery staff (13), built 25-12-2026, **not tested** (branch `delivery-staff`): staff records with import
  and export; Deliveries screen by date, slot and PIN; assign and reassign, one or many; proof (received by,
  time, remarks) needed to mark Delivered; failed delivery with reason, try again the same day, or
  reschedule with every date and slot check. Reminder follows the new date. Migrations
  `2026_12_25_110000_create_delivery_staff_table`, `110100_add_delivery_staff_to_orders_table`,
  `110200_create_delivery_assignments_table`, `110300_create_delivery_attempts_table`.
- [~] 12. Order work (12), built 25-12-2026, **not tested** (branch `order-work`): Quality Check, Delivery
  Assigned, Completed and Delivery Failed statuses (first two may be skipped; the app gets a status it
  knows plus the exact label); internal notes; packing slip print page without prices; delivery date
  from / to, slot and PIN filters, also in the export; "By" column in the order history. Migration
  `2026_12_25_100000_create_order_notes_table`.
- [~] 13. Payments screen (11, 16), built 25-12-2026, **not tested** (branch `payments-stock`): Orders > Payments
  lists every payment with filters, search and export; its page shows refunds and who asked. Staff can return
  money held for an expired, cancelled or rejected order, and ask again after a failed refund (D26). Test
  payments are marked. Super admin, Manager and Finance manager. Full amount only: partial refunds need
  the owner's policy. No migration.
- [~] 14. Inventory (5), built 25-12-2026, **not tested** (branch `payments-stock`): Catalogue > Stock lists every
  variant with stock, reserved, available and in / low / out filter; its page adds or takes out stock (received,
  damaged, written off, correction) with reason and remarks, and shows the full history with who and which
  order (D27). "Low stock" label in admin and on the website; the API has a new `stock_status`, not used by the app
  yet. Super admin, Manager, Catalogue manager and Operations. Migration
  `2026_12_25_130000_create_stock_movements_table` (run in maintenance mode). Needs `npm run build`.
- [~] 15. Reports (18), built and tested by the test suite 29-12-2026 (branch `dashboard-reports`): sales, orders, customers,
  products, inventory, payments, coupons, delivery; dates, groupings, totals, export in CSV, XLSX and XLS (D-15a). New
  ability `sales.view`. No migration. Tests: `ReportsTest` (14). Left: browser check.
- [~] 16. Admin users and roles (2), built 25-12-2026, **not tested** (branch `admin-users-audit`): System > Admin
  users to add, edit, switch off and delete, export only; Catalogue manager, Customer support, Finance manager
  and Delivery manager roles; nobody changes their own role or removes the last super admin (D24). Someone
  switched off, or given a new password, is signed out at their next click. No migration.
- [~] 17. Audit log (2.2), built 25-12-2026, **not tested** (branch `admin-users-audit`): System > Change log, super
  admin only, read and export: who, when, record, field, old and new value for price, stock, settings, admin
  users, and customer approval and block / unblock. Secrets without values, customers by number (D25). Order
  cancellations and refunds keep their own history. Migration `2026_12_25_120000_create_audit_logs_table`.
- [~] 18. Dashboard (16.1), built and tested with point 15: pending approvals, stock alerts, refunds, awaiting packing and
  delivery, total orders, average order. Sales money only for roles with `sales.view`. Left: browser check.

**Catalogue and booking**
- [~] 19. Product (4), built 28-12-2026, **not tested** (branch `products-booking-coupons`): minimum quantity and
  step, variety, grade, flower type, stem and box units, stems per pack, three labels, duplicate, archive, sale
  schedule, page address and SEO fields, all in the sheet too. Search by category and colour. Price filter on the
  website for approved customers only (D-19a). Migrations `2026_12_28_100000`, `100100`, `100200`. Needs
  `npm run build`. Left: the app does not use the new fields yet, the minimum quantity and step included (NEXT-SESSION.md, A2, A3).
- [~] 20. Booking (6), built 28-12-2026, **not tested** (same branch): cut-off time, delivery weekdays, notice in
  hours, product lead time and dates, closing one slot on one date. One shared `BookingRules` for product page,
  checkout, placement, API and reschedule (D-20a). Migrations `2026_12_28_100300`, `100400`.
- [~] 21. Coupons (10), built 28-12-2026, **not tested** (same branch): limited to products, categories or a customer
  group; Draft; combining with offer prices (D-21a). Migration `2026_12_28_100500`.

**Website, messages and SEO**
- [~] 22. Product questions, answers and reports (14), built 25-12-2026, **not tested** (branch `website-seo`):
  signed-in customers ask on the product page; staff answer, publish or turn down (Catalogue > Questions: Super
  admin, Manager, Customer support). Reviews, questions and answers can be reported once per customer; Catalogue >
  Reported content takes down or keeps (D-22a, D-22b). Website, API, export-only lists. Left: messages about them
  (point 23) and the app screens. Migrations `2026_12_25_140000`, `140100`, `140200`.
- [~] 23. Messages (15), built 28-12-2026, **not tested** (branch `messages`): customer messages for payment success /
  failed / late, processing, refund asked / issued / failed, and an answered question; staff emails for a new paid order,
  a late payment, a cancellation or a request for one, a failed refund, a new question, reported content. Promotions >
  Campaigns (push and email, drafts, counts). Offers only after a yes: app switches now start off, website Account
  Details and sign-up box, unsubscribe link (D-23a, D-23b, D-23c). Left: the message templates still have no admin
  screen. Migrations `2026_12_28_110000`, `110100`, `110200`.
- [~] 24. SEO (19), built 25-12-2026, **not tested** (branch `website-seo`): sitemap, robots.txt, canonical, noindex
  on private pages, structured data without any price, social tags, GA4 that loads only after the visitor accepts
  (D-24a, D-24b). Left: the owner's measurement ID, Search Console and sharing picture
  ([google.md](06-integrations/google.md)). Migration `2026_12_25_141000`.
- [~] 25. Smaller website items (8, 9), built 25-12-2026, **not tested** (branch `website-seo`): wishlist to cart, social
  links in the footer, category SEO title, description and text, Offers page coupon banner (D-25a). Migrations
  `2026_12_25_142000`, `142100`.

**App, the rest** (17)
- [~] 26. App extras, built 28-12-2026, **not tested** (branches `app-push-release` in the app, `app-api` here): links
  that open in the app, update prompt, policy page links, price filter for approved customers, intro screens
  (D-26a to D-26c). Migration `2026_12_25_150000`. **Push is not working yet:** it needs the owner's yes for two
  packages and the Firebase files, see `docs/06-integrations/firebase.md`.
- [~] 27. Release, built 28-12-2026, **not tested** (same branches): account deletion in the app and at
  `/delete-account` (D-27a), Android release signing that stops without the key (D-27b), iOS team and entitlements
  settings. Migration `2026_12_25_150100`. The keys, the Apple team id and the first iOS build are the owner's.

**Server** (21)
- [~] 28. Backup and error monitoring, built 28-12-2026, **not tested** (branch `backup-monitoring`): nightly backup of the
  database and uploaded images, read back before it counts, old ones thinned out, emails when one fails or is missing;
  restore and rehearsal steps ([backup-restore.md](07-operations/backup-restore.md)). Emails, grouped and without
  customer data, for errors, failed jobs, a refund out of tries, a stopped scheduler or queue worker
  ([monitoring.md](07-operations/monitoring.md); D-28a, D-28b). No migration, no package. Only the logic was tried in a
  script with a stand-in for mysqldump; no real backup or restore was made. Left for the owner: `BACKUP_PATH`, the
  weekly copy off the server, one rehearsed restore.

**Optional in the document, not built:** review photos, recently viewed, share, repeat order, newsletter,
quantity pricing, delivery zones, delivery-person login, photo / OTP proof, PDF reports.

**Owner to decide** (28): inventory method; delivery slots, cut-off and days; cancellation and refund rules;
who may review (buyers only or all approved); delivery proof type; policy page texts.

Not gaps, owner's decisions: no passwords, one level of categories, no maximum-discount cap on coupons.

Browser test of the `razorpay` branch, 24-12-2026 (`florex_qa`, bypass on, desktop and 390 px): checkout, COD
refused on web and API, no keys, wrong key, admin, unapproved customer, console and CSP all pass. Five
wording fixes done (migration `2026_12_24_190000`), not rechecked in a browser. Also found:
- [~] The Mark Processing popup says the customer is told: the message is now sent (point 23), not tested.
- [ ] This PC's PHP has no CA file (`curl.cainfo` in `C:\php83\php.ini`), so it cannot reach Razorpay. Set it
  before trying test keys here.
- [ ] Not tested: real payment, webhook, refund, the 15-minute expiry, a real phone.
