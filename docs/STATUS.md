# FLOREX — Pending / Completed

Single source of truth for progress. **Update this file whenever a task changes state.**

Legend: `[ ]` pending · `[~]` in progress · `[x]` completed · `[!]` blocked

Last updated: **04-12-2026**

---

## Summary

| Phase | Scope | Progress |
|---|---|---|
| 0 | Groundwork | `[x]` completed |
| 1 | Schema + domain Actions | `[x]` completed — suite green at 360 tests |
| 2 | API v1 | `[~]` 48 endpoints live — everything but Razorpay, which is blocked on client keys |
| 3 | Storefront Blade | `[~]` in progress — 62 routes, 16 controllers, 43 views; Livewire blocked |
| 4 | Cuba admin | `[~]` in progress — auth, roles and the rule-5 confirmation queue live; Cuba skin blocked |
| 5 | Notifications | `[ ]` pending |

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
  timezone `+05:30` so `timestamp` columns are stored UTC and read back as IST.
- 12 unit tests cover Money and Dates.

## Phase 1 — Schema + domain Actions

- [x] Customers — users (phone-keyed, no password), addresses, device tokens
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
   `password`, `email_verified_at` and `remember_token` columns that the phone-keyed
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
`ReviewRepository::byIds()` with `ListReviewsByIdsAction`, so the testimonials section's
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
- [x] `POST /api/v1/auth/firebase` — verify Firebase ID token, issue Sanctum token
- [x] Token refresh + revocation
- [x] Catalog endpoints (categories, colours, products, filters, detail, related, search)
- [x] Delivery endpoints (PIN check, available dates, available slots)
- [x] Cart + wishlist endpoints (guest cart via `X-Cart-Token`, merge on sign-in)
- [x] Address endpoints (list, create, update, delete, set default)
- [x] Order endpoints (quote, place, list, track, cancel)
- [!] Razorpay endpoints (create, verify, webhook) — **blocked**: waiting on client API keys
- [ ] Notification-centre endpoints — `GET /notifications`, `/unread-count`,
      `POST /notifications/{id}/read`, `/read-all`, `DELETE /notifications/{id}`,
      `GET|PATCH /notifications/preferences`. Listed in
      [`03-api/endpoints.md`](03-api/endpoints.md) but **not built**: the Notifications
      module has migrations, models and enums only — no Actions or repositories yet, so
      there is nothing to delegate to. Belongs with phase 5, which owns that module.
- [x] Review endpoints (list, submit — lands pending for moderation)
- [x] Content endpoints (home sections, banners, pages, FAQs, settings, bootstrap, contact)
- [x] FCM device-token registration
- [x] App-version gate
- [x] API Resources for every response

48 endpoints live, 146 feature tests under `tests/Feature/Api/`, full suite green at 380.
Two groups remain: Razorpay (blocked on client keys) and the notification centre (needs
phase 5 Actions). Everything else in `03-api/endpoints.md` is built and tested.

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
- [~] Cart, checkout — cart done incl. writes; checkout renders, placing an order is blocked
- [x] Firebase OTP login/verify screens in FLOREX visual language
- [x] Account: dashboard, profile, addresses (incl. promote-to-default), wishlist, orders, tracking
- [x] CMS pages: about, delivery, policies, FAQ via the `/{slug}` catch-all
- [x] Contact page — enquiry form on `SubmitContactFormAction`, `throttle:6,1` on the POST
- [x] Remove prototype remnants (`all-pages`, `approval-status`, "Approved only" labels)
- [x] Form UX: red `*`, per-field messages, scroll to first invalid
- [ ] Six Livewire components — **blocked**, see below
- [ ] Content cache invalidation on admin save (Phase 4 owns the admin write side)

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
- **43 Blade views and components** (19 pages, 24 components), including `x-product.price` as the single money
  formatter and `x-product.display-price` as the single "which variant do we quote" rule.
- 62 web routes; a route is registered only in the change that creates its controller.
  The one public write, `POST /contact`, is throttled.

Verified by request against the seeded database: all 14 page routes return 200, a missing
product and an unknown slug return 404, guest access to `/account` redirects, an empty
cart redirects off `/checkout`, the PIN check renders both the serviceable and the
non-serviceable branch, money renders as `₹1,095` with real discount percentages, and the
homepage renders all six seeded sections in admin order. Testimonials correctly do not
render — there are no approved reviews on a fresh install.

### Blocked

- **`composer require livewire/livewire` was denied by the Phase 3 session's permission
  policy.** Livewire is a locked decision in `CLAUDE.md` and six components need it:
  `ShopFilters`, `CartManager`, `CheckoutForm`, `WishlistToggle`, `AddressBook`,
  `OtpLogin`. Needs an explicit approval from the project owner. Nothing was worked around:
  every screen above has a working server-rendered path (GET filter form, GET PIN check,
  POST cart writes), so Livewire is an upgrade to those, not a prerequisite.
- **Placing an order** needs the Razorpay keys. An order must never exist without a
  server-verified payment (business rule 3), so `POST /checkout` is deliberately unwritten.
- **Firebase service-account JSON** — the OTP screens and the token-exchange path are
  built against the `VerifiesFirebaseTokens` seam, but a real sign-in cannot complete
  until the credentials land.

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

- [ ] Extract Cuba layout, prune assets (skip ~1,311 demo images) — **blocked**, see below
- [ ] Wire SCSS through Vite — **blocked**: needs a second entry in `vite.config.js`, which
      belongs to the storefront session
- [ ] Rebuild sidebar to FLOREX menu
- [x] Admin auth + roles
- [~] Dashboard — the rule-5 count only; the rest arrives with the screens that own
      those numbers
- [ ] Catalog CRUD (products, variants, galleries, taxonomy)
- [x] **Order confirmation queue** (business rule 5)
- [ ] Serviceable PIN codes
- [ ] Delivery slot calendar + capacity
- [ ] Coupons and offers
- [ ] Review moderation
- [ ] Content: settings, pages, FAQs, banners, home sections, menus
- [ ] Media library
- [ ] Customers
- [ ] Contact submissions
- [ ] Livewire tables: highlighted header, server-side pagination, sortable
- [ ] CSV / XLSX / XLS import + export on every list screen

33 admin tests under `tests/Feature/Admin/`, full suite green.

Delivered:

- **A 10th module, `Admin`** (`Florex\Admin`), PSR-4 registered with its own
  ServiceProvider. It owns admin accounts, roles and panel chrome only — a per-feature
  screen belongs to its own module (`Orders\Http\Controllers\Admin\…`), as
  [`05-admin/screens.md`](05-admin/screens.md) maps them.
- **`admin_users`, separate from `users`.** Customers are phone-keyed with no password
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
   **Still outstanding:** `reviews.approved_by`, `media.uploaded_by` and
   `contact_submissions.handled_by` keep the old `users` key until the screens that write
   them are built. Repoint each one then.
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

- **The Cuba skin.** `Cuba design/laravel.zip` is still a zip inside a 363 MB folder, and
  wiring its SCSS needs a second Vite entry in `vite.config.js`, which the storefront
  session owns. The panel therefore ships with a self-contained `<style>` block today: it
  renders and works with no build step, and the Cuba skin replaces that block rather than
  the markup.
- **`/admin` (bare) 404s.** The storefront's one-segment CMS catch-all
  (`routes/web.php` `/{slug}`) matches `admin` and is registered first. The dashboard is
  at `/admin/dashboard`; a redirect at `/admin` is registered and unreachable until the
  storefront excludes the prefix. Asked.
- **`spatie/laravel-permission` is NOT installed.** `05-admin/cuba-integration.md` names
  it, but the four roles are fixed and specified up front, so they are an enum here
  rather than editable rows — and a dependency change needs the owner's approval.
  `AdminRole::abilities()` is the seam to replace if roles must become admin-editable.

## Phase 5 — Notifications

- [ ] FCM push channel
- [ ] Mail channel
- [ ] SMS driver interface (WhatsApp left pluggable)
- [ ] Database channel for in-app notification centre
- [ ] Admin-editable templates per event per channel
- [ ] Transactional events: placed, confirmed, rejected + refund, payment, out for
      delivery, delivered, cancelled, review request
- [ ] **Scheduled day-before delivery reminder**
- [ ] Admin alerts: confirmation queue, payment received, slot near capacity
- [ ] Queue worker + scheduler configured

---

## Blocked / waiting on client

| Item | Needed for | Status |
|---|---|---|
| Firebase project + service account JSON | Phase 2 auth | `[!]` waiting — using Firebase test numbers meanwhile |
| Razorpay API keys | Phase 2 payments | `[!]` waiting |
| DLT / TRAI SMS template registration | Phase 5 order SMS | `[!]` waiting — paperwork, has lead time |
| Flutter app design | App build (not backend) | `[!]` waiting — does not block the API |
| Real catalogue data (products, photos, prices) | Launch | `[!]` waiting — prototype demo data seeded meanwhile |

---

## Decision log changes

Any change to a locked decision must be recorded in
[`00-overview/decisions.md`](00-overview/decisions.md) and reflected in `CLAUDE.md`.
