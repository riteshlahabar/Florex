# FLOREX — Project Rules

Single-vendor, B2C flower e-commerce for **Nashik, Maharashtra**. Brand: *FLOREX — Flower
Exchange*. Tagline: *"Every Flower. Every Market. One Platform."*

Two clients share one Laravel backend:

| Client | Stack | Source of design |
|---|---|---|
| Customer storefront | Blade + Livewire 4 | `FLOREX.zip` prototype (hand-written CSS) |
| Customer mobile app | Flutter | design pending; backend serves `/api/v1` |
| Admin panel | Blade + Bootstrap 5 (Cuba) | `Cuba design/laravel.zip` |

The Flutter app lives in `../customer_florex_app`; its own rules are in `../customer_florex_app/CLAUDE.md` (Riverpod + MVVM).

> **Read `docs/INDEX.md` before starting any task.** Track progress in `docs/STATUS.md`.

---

## The five business rules

These are not preferences. They drive the schema, the API and the UI. Breaking any of
them is a bug.

1. **Advance pre-booking only.** No same-day, no instant delivery. Delivery dates must
   respect a configurable minimum lead time and a maximum advance window.
2. **PIN-gated delivery.** Only admin-configured Nashik PIN codes are serviceable.
   Checked on the product page *and* re-validated at checkout. Never trust the client.
   (City / state / all-India service areas are built but paused - see decision D4b.)
3. **Prepaid online only, through Razorpay.** No cash on delivery (D22). The payment is
   verified server-side and its verification confirms the order automatically. Orders
   placed as COD before 24-12-2026 stay readable; none can be placed. (Changed 24-12-2026.)
4. **Date + time slot with capacity.** Slots are admin-defined and can sell out.
   Capacity is enforced with a locked counter row, not an optimistic count.
5. **Stock is checked and held.** Placing an order reserves stock under row locks;
   confirmation deducts it; rejection, cancellation and expiry release it. Every order
   starts `awaiting_confirmation` with payment `pending`, waits for its payment
   (expires after `orders.payment_window_minutes`) and is not an admin's to accept.
   Staff start or cancel a paid order from the dashboard's New orders card.
   Order status and payment status are separate; an order is never "refunded" until
   a refund is processed. A late online payment is flagged, never auto-confirmed or
   auto-refunded. (Changed 24-12-2026.)

## Storefront is fully dynamic

**No hardcoded copy, images, links or rules in storefront Blade.** Every string, image,
menu item, banner, slot, PIN code, FAQ and policy is a database row the admin edits.
The homepage is composed of **typed, orderable sections** (hero slider, category grid,
product carousel, CTA strip) — a fixed set of section types, not a free-form builder.

Seeders load the prototype's exact copy and images, so the storefront renders identical
to `FLOREX.zip` on a fresh install while remaining fully editable.

**Every storefront page uses its `FLOREX.zip` page's markup and class names** (e.g.
`flow-hero`, `cart-line`, `auth-shell`, `account-welcome`), styled by the prototype CSS in
`resources/css/storefront/`. Only the content is dynamic. Do not invent new page layouts;
additions go in `resources/css/storefront/extensions.css`. Deliberate deviations are
listed in `docs/04-storefront/pages.md` (e.g. the order-received page never says
"confirm" — rule 5).

The API serves the same dynamic content, so the Flutter home screen is admin-driven too.

## Locked decisions

| Area | Decision |
|---|---|
| Auth | **Mobile number + one-time code on WhatsApp** (D20), issued by FLOREX, on web *and* app → exchanged for a **Sanctum** token |
| Passwords | None. The mobile number is the unique identifier; email is required as a contact |
| Approval | An admin approves a customer before prices and buying (D21). Ask `Customers\Support\PriceAccess`; never send a price without it |
| Payments | **Razorpay** — server-side signature verification + webhook |
| Admin UI | **Cuba Blade template. No Filament.** Livewire tables, not Cuba's DataTables |
| Admin roles | Eight fixed roles as an enum (`Admin\Enums\AdminRole`) with abilities, given on System > Admin users. **No `spatie/laravel-permission`** |
| Notifications | FCM push + email + SMS. WhatsApp through the owner's `whatsapp_web` service, see `docs/06-integrations/whatsapp.md` |
| Images | No central media library: each module uploads its own images via `App\Support\Images\ImageStore` |
| Build order | Engine first: schema → API → storefront → admin |
| Database | MySQL `florex` |

Rationale and alternatives considered: `docs/00-overview/decisions.md`.

### Packages in use

| Package | For |
|---|---|
| `livewire/livewire` ^4 | admin tables and storefront components (cart, wishlist, checkout slots, shop filters) |
| `laravel/sanctum` | API tokens after the code is verified |
| `kreait/firebase-php` | FCM push only - Firebase no longer authenticates anyone |
| `phpoffice/phpspreadsheet` | admin CSV / XLSX / XLS import and export |
| `sass` (npm, dev) | compiles the Cuba admin SCSS |

Adding any other package needs the owner's approval first.

---

## Architecture

Modular monolith. Modules live in `app/Modules/<Module>/`, PSR-4 registered, **one
ServiceProvider per module**. Group by feature, then by function.

```
Controller (validate + delegate)  ->  thin, no business logic
  FormRequest                     ->  validation + field messages
  Action                          ->  one use case, one public method
  Repository                      ->  all queries; no queries in controllers
  Model                           ->  relationships + casts only
```

Modules: `Admin` `Customers` `Catalog` `Delivery` `Cart` `Orders` `Payments` `Offers`
`Content` `Notifications`. Livewire components are registered in their module
ServiceProvider; storefront component views live in `resources/views/storefront/livewire/`.

**Business rules live in Actions**, never in controllers. Web and API both delegate to
the same Action so the two clients can never disagree about what is deliverable.

Shared primitives live in `app/Support/` — use them, do not re-implement:

| Primitive | Use |
|---|---|
| `Money` + `Casts\MoneyCast` | integer paise, Indian formatting, all currency maths |
| `Dates` | `dd-mm-yyyy` formats, IST conversion, IST `today()`, `dd-mm-yyyy` parsing |
| `Cache\ModelCache` | cache Eloquent reads as raw attribute rows. **Never cache models, `Money` or Carbon** - they come back as `__PHP_Incomplete_Class` on a warm cache |
| `Admin\DataTable` + `Admin\Import` / `Admin\Export` | the admin list-screen base: sort, paginate, import, export |
| `Html\SafeHtml` | sanitise admin-entered HTML on save |
| `Modules\ModuleServiceProvider` | base module provider; a module declares `$module` |

### Hard limits
- **Every file under 300 lines.** Split by responsibility, not convenience.
- One class, one responsibility. Follow SOLID.
- No speculative code, fields or tables that no requirement needs.

## Conventions

| Rule | Detail |
|---|---|
| Money | **Integer paise only.** `₹795` is stored as `79500`. Never float, never decimal |
| Timezone | `Asia/Kolkata` app clock and `+05:30` DB session. Datetimes are written and read as the **IST wall clock**. **Never call `->utc()` before saving** - see `docs/00-overview/conventions.md` |
| Dates | `dd-mm-yyyy`; date-time `dd-mm-yyyy HH:mm` |
| Order numbers | `FX` + sequential, e.g. `FX10248` |
| SKU | `FLO-<TYPE>-<NNN>`, e.g. `FLO-ROSE-010` |
| Prices | Live on the **variant**, not the product |

## Forms

- Required fields marked with a red asterisk (`*`).
- Validate per field with field-specific messages.
- On failure, scroll to and highlight the first invalid field, message shown inline.

## Admin tables

Highlighted header row · server-side pagination · sortable columns · import **and**
export in CSV, XLSX and XLS on every list screen.

**Deliberate exception:** orders, payments, stock, reviews, product questions, reported content, customers,
contact messages, media, campaigns, admin users and the change log are **export-only** - importing them would forge sales, money, reviews, identities
or customers' words. A failed import batch writes nothing.

## Admin design

The panel uses Cuba's own layout (`page-wrapper` / `page-header` / sidebar / `page-body`
/ footer) and Cuba's JS from `public/admin/cuba/`. Cuba's SCSS is compiled from
`resources/scss/admin/style.scss`, a **second Vite entry** kept apart from the storefront
bundle. Every admin view uses **Cuba markup and class names directly** (page-title +
breadcrumb, card-header/card-body, form-control, btn btn-*, table with `thead.bg-primary`,
badge-light-*) via `components/admin/{layout,card,field,widget}`; `_florex.scss` restyles no
Cuba component. The sidebar comes from
`config/admin-nav.php`; each item names an ability and an icon from Cuba's SVG sprite.

## Security — check before completing any task

Scan changed code for:

- SQL injection; raw or string-interpolated queries
- Mass assignment without `$fillable`
- Missing endpoint authorization
- **IDOR on `/{id}` routes** — always scope to the authenticated user
- Committed credentials or keys
- Unvalidated uploads

Project-specific musts:

- **Sign-in codes**: stored as a hash, single use, with a per-number cooldown and an
  attempt cap. The number a session is issued for is the one the *verified* code was
  issued against — never a field from the request body. Sending a code answers the same
  way whether or not the number has an account.
- **Mail credentials** live in the `settings` table, edited in the admin panel. The
  password is a `password` setting: encrypted at rest, never rendered back into a form
  or an export.
- **Change log**: an Action that changes a price, stock, setting, role or customer account calls
  `Admin\Actions\RecordAuditAction` in its own transaction (D25). Secrets are logged without a value.
- **Stock**: only `Catalog\Actions\MoveStockAction` writes `stock` or `reserved_stock`, on rows the caller
  locked; it keeps the stock history (D27).
- **Razorpay**: verify the payment signature server-side and handle the webhook. A
  client-reported "payment success" is never trusted.
- Re-validate PIN serviceability, delivery date rules and slot capacity at order
  placement, regardless of what the client sent.

---

## Working agreement

1. Read `docs/INDEX.md`, then the relevant module doc under `docs/02-modules/`.
2. Update `docs/STATUS.md` when a task moves to in-progress or completed.
3. Keep module docs current — if you change a table, Action or endpoint, update that
   module's `schema.md` / `actions.md` / `api.md` in the same change.

## Note on Laravel Boost

Boost is installed (`laravel/boost` dev dependency, MCP server configured). The
Boost-generated guidelines are merged **below** this line; the FLOREX rules above
always win where the two differ — in particular the 300-line file limit, the
module layout and the money/date conventions.

The original Boost bootstrap stub is preserved at
`docs/07-operations/_boost-bootstrap-original.md`. If `boost:install` is ever re-run,
re-merge rather than letting it overwrite this file.

---

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
