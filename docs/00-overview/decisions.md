# Decision Log

Every locked decision, why it was chosen, and what was rejected. Any change here must be
reflected in `../../CLAUDE.md` and noted in `../STATUS.md`.

All decisions below were confirmed with the client on **04-12-2026**.

---

## D1 - Admin panel: Cuba Blade template, not Filament

**Decided:** Use the Cuba template (Blade + Bootstrap 5 + SCSS) for the admin panel.

**Why:** The client supplied Cuba specifically as the admin design. The global standard
preferring Filament is overridden by this explicit instruction.

**Rejected:** Filament (would not look like Cuba); Cuba shell wrapping Filament pages
(Filament ships its own Tailwind build and the two conflict).

**Consequence:** Admin CRUD is hand-built rather than generated. More work, full visual
control.

## D2 - Cuba assets only, not Cuba packages

**Decided:** Take Cuba layout plus a pruned asset set. Do not install Cuba dependencies.

**Why:** Cuba targets Laravel 12 and ships `yajra/laravel-datatables ^12`,
`prettus/l5-repository` and `laravel/ui`, several of which will not install cleanly on
Laravel 13.45. Hand-written Repositories are required by the global standard anyway.

**Consequence:** Admin tables are built with **Livewire**, not DataTables.
Roughly 1,311 Cuba demo images are not copied.

## D3 - Single vendor, B2C only

**Decided:** One seller. No vendor accounts, no payouts, no B2B pricing tiers.

**Why:** Client confirmed, despite the "Flower Exchange" branding suggesting a
marketplace.

**Consequence:** No vendor ownership columns on products or orders. Avoids a schema that
would be painful to retrofit, but would also be wasted work if built speculatively.

## D4 - Authentication: Firebase phone OTP on both clients

**Decided:** Firebase Phone Auth on web **and** app. Client verifies the phone with
Firebase, posts the Firebase ID token, the server verifies it and issues a Sanctum token.

**Why:** Client chose Firebase. Using it on both clients keeps one user base with no
passwords anywhere.

**Rejected:** Server-generated OTP with an SMS gateway (needs DLT registration before
login works at all); email plus password on web only (a customer who signed up in the app
would have no website password - ongoing support friction).

**Consequence:** No `otp_codes` table, no OTP generation, no SMS gateway for login, no DLT
blocker for login. Phone is the unique identifier, email optional, no password column.
The prototype login and register pages deviate from their email/password design, and an
OTP entry screen is designed in the FLOREX visual language.

**Security:** Verify the token signature, issuer, audience and expiry against Google
public keys. Take the phone number **only from verified claims**.

## D5 - Payments: Razorpay

**Decided:** Razorpay for UPI, card and net banking.

**Consequence:** Server creates the order, verifies the signature, and handles a webhook.
Refunds are required for the business rule 5 rejection path.

## D6 - Storefront is fully dynamic, admin-managed

**Decided:** No hardcoded copy, images, links or rules in storefront Blade. Everything is
a database row the admin edits.

**Why:** Client requirement - the site is client-managed after handover.

**Consequence:** `Content` becomes a first-class module (settings, pages, FAQs, banners,
home sections, menus, media). Caching becomes mandatory. Roughly doubles the admin build.
**Seeders load the prototype copy and images**, so a fresh install renders identical to
`FLOREX.zip` rather than blank. The API serves the same content, so the Flutter home
screen is admin-driven too.

## D7 - Homepage: typed orderable sections

**Decided:** A fixed set of section types (hero slider, category grid, product carousel,
CTA strip, testimonials), each configurable, toggleable and reorderable.

**Rejected:** Free-form drag-and-drop page builder (much more work, client can break the
layout); fixed layout with editable content only (too rigid).

## D8 - Build order: engine first, then design

**Decided:** Phase order is schema and Actions, then API v1, then storefront Blade, then
Cuba admin.

**Why:** Converting 23 pages to static Blade with hardcoded copy would mean gutting and
re-templating every one of them later - the same work twice. The catalogue shape is
already fully known from the prototype, so the schema needs no guessing. The API is the
long-lead item for the Flutter team, who can integrate while their design is still being
made. D6 makes this stronger still: a dynamic storefront cannot render without the
content tables.

**Rejected:** Static designs first (most Blade rewritten); admin first (delays the
Flutter team).

## D9 - Notifications: push, email, SMS. WhatsApp pluggable

**Decided:** FCM push, email and SMS at launch. WhatsApp out of scope.

**Why:** Client confirmed WhatsApp is not required. A grep of the prototype found no
WhatsApp, `wa.me`, `tel:` or `mailto:` link anywhere - there was nothing in the design to
preserve.

**Consequence:** Channels sit behind an interface so WhatsApp can drop in later. A
WhatsApp contact number becomes an ordinary admin **setting** with an optional floating
button, since the storefront is fully dynamic anyway.

**Note:** DLT/TRAI template registration is still required for transactional order SMS.
Firebase covers login only.

## D10 - Database: MySQL

**Decided:** MySQL, database `florex`, local defaults (`127.0.0.1:3306`, user `root`,
empty password).

**Rejected:** SQLite (fine for prototyping, not for the real deployment); PostgreSQL.

## D11 - Install Laravel Boost

**Decided:** Install `laravel/boost --dev` as the project CLAUDE.md stub instructed.

**Why:** Gives version-correct Laravel 13 doc lookups, DB schema and route introspection,
and error/log reading for future sessions.

**Consequence:** `boost:install` will try to overwrite `CLAUDE.md`. Its output must be
**merged**, not allowed to clobber the project rules. The original stub is preserved at
`../07-operations/_boost-bootstrap-original.md`.

## D12 - Prototype remnants removed

**Decided:** Drop `all-pages.html`, the "PROJECT PAGES" mega-menu, `approval-status.html`
and the "Approved only" sort labels.

**Why:** `all-pages.html` and the mega-menu are prototype navigation scaffolding. The
customer-approval workflow was removed in the December 2026 prototype update, so the
approval page and labels are dead remnants.

---

## D13 - Timezone: IST app clock, UTC storage via the connection timezone

**Decided:** `config/app.php` timezone is `Asia/Kolkata` (env `APP_TIMEZONE`), and the
MySQL connection sets `timezone` to `+05:30` (env `DB_TIMEZONE`).

**Why:** The two conventions - "app timezone Asia/Kolkata" and "store UTC, display IST" -
pull in opposite directions if only the PHP clock is set. With both in place:

- PHP and Carbon run on an IST clock, so `now()`, the minimum lead time and slot
  cut-offs cannot shift the delivery date between 00:00 and 05:30 IST.
- MySQL `timestamp` columns (what `timestamps()` creates) are converted by the engine
  using the session timezone, so they are stored as UTC internally and read back as IST.
- `date` and `datetime` columns keep the literal IST wall-clock value, which is what a
  delivery date and a slot window are.

**Consequence:** `DB_TIMEZONE` must stay in step with `APP_TIMEZONE`. Changing one
without the other re-interprets every stored `timestamp`. Calendar maths still goes
through `App\Support\Dates` rather than bare `now()`.

**Rejected:** app timezone UTC with conversion at the edges - every lead-time
calculation becomes a place where the date can silently slip by a day.

**In practice (measured 05-12-2026):** with both clocks at IST, application code writes and
reads the IST wall clock; a raw `datetime` column holds `18:00` for 18:00 IST. Never call
`->utc()` before saving. See [conventions.md](conventions.md#time).

## D14 - Admin roles: a fixed enum, not spatie/laravel-permission

**Decided:** four roles (Super admin, Manager, Operations, Content editor) as
`Admin\Enums\AdminRole`, each mapping to `AdminAbility` values. Routes and sidebar items
gate on abilities, never on the role.

**Why:** the roles are fixed and specified up front; a permissions package and its tables
would be speculative. **Consequence:** `AdminRole::abilities()` is the seam to replace if
roles must become admin-editable.

## D15 - Some admin lists are export-only

**Decided:** orders, reviews, customers, contact messages and media export but do not
import. **Why:** importing them would forge sales, reviews, identities or customers'
words. Configuration data (PIN codes, slots, products, coupons, content) imports.

## D16 - Storefront pages keep the FLOREX.zip markup

**Decided (owner, 05-12-2026):** every storefront page uses its prototype page's markup
and class names, with dynamic content. **Why:** the prototype is the approved design.
Deviations are listed in [pages.md](../04-storefront/pages.md).

## D17 - Cuba SCSS compiled with sass

**Decided (owner, 05-12-2026):** add the `sass` dev package and compile Cuba's SCSS as a
second Vite entry, rather than shipping Cuba's precompiled 2.4 MB CSS.

---

## Open items - client paperwork, not blocking

| Item | Needed for |
|---|---|
| Firebase project and service account JSON | Phase 2 auth (Firebase test numbers used meanwhile) |
| Razorpay API keys | Phase 2 payments |
| DLT / TRAI SMS template registration | Phase 5 order SMS |
| Flutter app design | App build only - does not block the API |
| Real catalogue data | Launch - prototype demo data seeded meanwhile |
