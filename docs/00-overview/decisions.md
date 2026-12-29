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

## D4 - Authentication: an email one-time code, issued by FLOREX - SUPERSEDED by D20

**Decided (revised 08-12-2026):** FLOREX generates a numeric one-time code, emails it,
and exchanges a verified code for a Sanctum token - on web **and** app. The **email
address** is the unique identifier. No passwords anywhere.

**Why the revision:** the owner asked for the code to go to the customer's email address
rather than their phone. Firebase has no six-digit email-code product (it offers an email
*link*, or email plus password), so moving the channel means FLOREX owns the whole
mechanism: generate, store a hash, email, verify, expire. That is a small amount of code
against the alternative of a sign-in nobody can use, and it removes the wait on the
client's Firebase credential from the login path entirely.

**Superseded:** Firebase Phone Auth on both clients. The phone number was the identifier
and `phone_number` came from the verified token claims.

**Rejected:** Firebase email-link ("magic link") sign-in - a link in an email is awkward
on a phone that opens it in a different browser than the app, and it still needs the
Firebase project; email plus password (the prototype's design) - a password is a thing to
lose, reset and leak, and the owner wanted neither it nor a reset flow; keeping phone OTP
alongside email OTP - double the auth surface, tests and docs, for one customer base.

**Consequence:** an `email_otps` table (hash, expiry, attempts, consumed_at), two
endpoints (`/auth/otp/send`, `/auth/otp/verify`), two Actions, and an SMTP mailbox the
sign-in now depends on - so the mail credentials became admin-editable settings with a
test-email button (see D18). `users.email` is unique and required, `users.phone` is
nullable and is a delivery contact, `users.firebase_uid` is dropped. Firebase stays for
FCM push only. The prototype's login and register pages deviate from their
email/password design, and a code entry screen is designed in the FLOREX visual language.

**Security:** the code is stored only as a hash and compared in constant time; it is
single use; one live code per address; an attempt cap and a per-address cooldown sit
inside the Action, under a per-IP throttle on the route. The address a session is issued
for is the one the verified code was issued against, never a request field. Sending a
code answers identically whether or not the address has an account, so sign-in is not an
account-enumeration oracle. Full rationale: `docs/03-api/authentication.md`.

**Revised 10-12-2026 - separate Login and Sign up:** the owner asked that login ask
only for the code, and that the name be asked once, at sign-up, instead of on every
sign-in. Web has `/login` (email, then code) and `/register` (name + email, then code);
the app has Sign in and Create account screens; the API takes `mode` on verify. Sending
a code still answers identically for any address (no enumeration). A login for an
address with no account does not dead-end: after the code is checked the screen asks
for a name and the same, still-live code creates the account.

## D4b - Delivery areas beyond single PIN codes (10-12-2026) - PAUSED

**Status:** paused the same day at the owner's request. FLOREX delivers only to the Nashik
PIN list. The code stays in place, commented out where it is wired in (routes, admin nav,
Livewire registration, CheckServiceabilityAction, DeliverySeeder); search for
"SERVICE AREAS PAUSED" to switch it back on.


**Decided:** the owner asked to deliver by city, by state or all over India, beside the PIN
list. Admin > Delivery > Service areas manages `service_areas`; several can be active; the
most specific rule wins (PIN list, city, state, India). The PIN list is unchanged and keeps
its own charges. Places come from India Post's directory (`india_pincodes`). Business rule 2
in CLAUDE.md is reworded from "Nashik PIN codes" to "PIN codes and service areas".

**Rejected:** a third-party PIN lookup API (a network call inside the order transaction,
and a cost per check) - the directory is 0.5 MB of open data.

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

**Decided:** a fixed set of roles as `Admin\Enums\AdminRole`, each mapping to `AdminAbility`
values. Routes and sidebar items gate on abilities, never on the role.

**Extended 25-12-2026** (scope document, section 2.1): Catalogue manager, Customer support, Finance
manager and Delivery manager join Super admin, Manager, Operations and Content editor. The first four
kept every ability and their stored values. See [D24](#d24---who-may-change-an-admin-account-25-12-2026).

**Why:** the roles are fixed and specified up front; a permissions package and its tables
would be speculative. **Consequence:** `AdminRole::abilities()` is the seam to replace if
roles must become admin-editable.

## D15 - Some admin lists are export-only

**Decided:** orders, payments, reviews, customers, contact messages, media and admin users export but do not
import. **Why:** importing them would forge sales, reviews, identities or customers'
words. Configuration data (PIN codes, slots, products, coupons, content) imports.

## D16 - Storefront pages keep the FLOREX.zip markup

**Decided (owner, 05-12-2026):** every storefront page uses its prototype page's markup
and class names, with dynamic content. **Why:** the prototype is the approved design.
Deviations are listed in [pages.md](../04-storefront/pages.md).

## D17 - Cuba SCSS compiled with sass

**Decided (owner, 05-12-2026):** add the `sass` dev package and compile Cuba's SCSS as a
second Vite entry, rather than shipping Cuba's precompiled 2.4 MB CSS.

## D26 - Refunds from the payments screen (25-12-2026)

**Decided:** staff may refund a payment by itself only when FLOREX still holds money for an order that ended
undelivered (expired, cancelled or rejected): a late payment, or one whose refund failed.
`Orders\Support\PaymentRefundRule` is the one definition.

- **An order still going** is refunded by cancelling it, which also gives back its slot, coupon and stock.
- **A delivered order** has no refund here: the owner has not set that policy (scope 12.3).
- **Always the full amount left**, read from the recorded payment under its row lock. Partial refunds wait for
  the same policy; the code already counts what was returned, so only an amount is missing.
- **A failed refund** may be asked again: a new row, so the first attempt stays in the history.
- **Who asked** is kept in `refunds.processed_by`, for cancellations by staff too.

**Two abilities**, `payments.view` and `payments.refund`: Super admin, Manager, Finance manager. The older
"Refund late payment" on the order stays on `orders.confirm`, so no role lost anything.

## D27 - Stock history (25-12-2026)

**Decided:** every change of a variant's stock or reserved stock adds a line to `stock_movements`, in the same
transaction. `Catalog\Actions\MoveStockAction` is the only code that writes those two columns, so a line cannot
be forgotten. Lines are never edited or deleted; a mistake is put right with another line.

- **Two logs, one purpose each.** The stock history has every change, by staff and by orders. The change log
  (D25) keeps one line for each *staff* change, old and new count, next to price changes. An order's change is only
  in the stock history. So a staff change is in both on purpose, and counts must be added up from the
  stock history only.
- **Opening line.** The migration writes one for each variant that holds stock, so its lines add up to today's
  count. No count is changed.
- **Never below what orders hold**, on the stock page and now on the product form too. Before, the form took
  any number.
- **Operations may change stock** (`stock.manage`), because the scope gives them inventory (2.1). They still
  cannot edit products.
- **"Low stock"** is shown in admin, on the website and in the API as a label, never a number. It counts what is
  free to sell and uses the existing alert level setting.

---

## Open items - client paperwork, not blocking

| Item | Needed for |
|---|---|
| Firebase project and service account JSON | Phase 2 auth (Firebase test numbers used meanwhile) |
| Razorpay API keys | Phase 2 payments |
| DLT / TRAI SMS template registration | Phase 5 order SMS |
| Flutter app design | App build only - does not block the API |
| Real catalogue data | Launch - prototype demo data seeded meanwhile |

## D18 - Mail credentials are admin-editable settings, not `.env`

**Decided (08-12-2026):** the mailbox FLOREX sends from lives in the `settings` table and
is edited in the admin panel (Settings > Mail), with a **Send a test email** button on the
same screen. `.env` remains the fallback for any key left blank.

**Why:** sign-in now depends on email (D4), so the mailbox is no longer just where order
updates come from - a wrong SMTP password locks every customer out. The owner asked for
the credentials to be set in the panel: a shared-hosting handover, or a change of mail
provider, should not need a file edit and a deploy. And credentials that cannot be
*proved* from the screen that sets them are credentials nobody notices are wrong until a
customer cannot sign in, which is why the test email ships with them.

**Rejected:** keeping them in `.env` only (the owner's own instruction was the opposite,
and an SMTP change would mean editing a file on the server); a separate `mail_settings`
table (the `settings` table, its cache and its admin screen already exist - a second
mechanism to learn and maintain for eight rows).

**Consequence:** two new setting types - `password` (encrypted with the application key,
never rendered back into the form or an export, blank on save means "keep the stored
one") and `select` (a fixed option list, so a typo cannot break the mailer name). A
`RuntimeMailConfig` service pushes the saved values into the mail config at the point of
sending and discards the memoised mailer, which matters on a long-lived queue worker.
The settings import refuses credential keys outright: the export masks them, so a
round-trip would otherwise overwrite the real password with the mask.

**Security:** the password is encrypted at rest, masked everywhere it is displayed, and
excluded from import and export. Only `settings.manage` reaches the screen, which is
`SuperAdmin` alone.

## D19 - One standard address, stored in `full_address`

**Decided (17-12-2026):** every address is Address, Area / Locality, City / Village, Landmark,
District, State, PIN code, in that order, on every screen, email and export. All are required
except Landmark. `App\Support\Address\AddressFormat` is the only code that lays one out.

**Storage:** "Address" is the existing `full_address` column, which every row already fills.
`house_number` and `street` stay as they are, unwritten. `district` is a new nullable column
on `addresses` and `orders`.

**Why:** `full_address` already held the house and street text, so no row had to be rewritten
or parsed and nothing saved could be lost.

**Rejected:** a new `address_line` column (a second copy of `full_address` to keep in step);
dropping the two legacy columns (an installed app may still send them).

**Compatibility:** the API does not require `district`, `city` or `state`; it fills them in
from the PIN. The website and the new app form require them.

## D20 - Sign-in by mobile number, code on WhatsApp (24-12-2026)

**Decided (owner):** customers sign in with a mobile number and a one-time code sent on WhatsApp
through the owner's `whatsapp_web` service, connected by a QR code in the admin panel. Replaces
D4's email code. No passwords. Sign-up also asks for email, customer type, business name and GSTIN.

**Consequence:** `users.phone` is the identity and can no longer be edited in the profile; the
email can. `email_otps` became `phone_otps`. Sign-in depends on the WhatsApp service being up.

**Known gap:** a customer from before the change who never saved a number cannot sign in.

## D21 - Admin approves a customer before prices and buying (24-12-2026)

**Decided (owner):** a new account waits for approval. Only an approved customer sees prices or can
use the cart, coupons, checkout and orders. Guests browse without prices.

**How:** `users.approval_status` + `customer_approvals` (history). `Florex\Customers\Support\PriceAccess`
is the one definition; Resources, `DisplayPrice`, `ListProductsAction`, the `customer.approved`
middleware and the cart, coupon and order-pricing Actions all ask it. Customers from before the
change were set to approved.

**Consequence:** there is no guest cart any more; one built by an older app is merged after sign-in.

## D22 - Prepaid only, no cash on delivery (24-12-2026)

**Decided (owner):** every order is paid in full online through Razorpay. Replaces the COD half of
business rule 3.

**How:** `PaymentMethod::offered()` is Razorpay only, so `cod` fails validation on web and API. The
`checkout.cod_enabled` and `orders.cod_approval_minutes` settings, the automatic rejection, cash
collection and cash refunds are gone. `PaymentMethod::Cod` and `Payment::METHOD_CASH` stay only so
old orders can be read.

**Consequence:** a verified payment confirms an order with nobody watching, so the New orders card
lists paid orders not yet started and staff get the `admin.payment.received` email.

## D23 - Bypass Razorpay until its keys arrive (24-12-2026)

**Decided (owner):** the Razorpay code is complete, but until the real keys arrive orders go through
without a real payment.

**How:** `RAZORPAY_BYPASS=true` in `.env` (default `false`). Right after placement the server records
a verified payment with method `test` and reference `bypass_<order number>` and marks the order paid,
so everything after it runs as normal. `RazorpayConfig` is the only place that decides. No request
can turn it on, and it is ignored with a logged warning when the key is a live one.

**Rejected:** faking Razorpay's answers (a second code path that looks real in the data); a switch in
the admin panel (one wrong click would give flowers away).

**Consequence:** test orders count as sales in the dashboard. Clear them, and set the key to `false`,
before real customers order.

**Also:** the integration uses Laravel's HTTP client, not the `razorpay/razorpay` package.

## D24 - Who may change an admin account (25-12-2026)

**Decided:** only `admins.manage` (Super admin). The rules are in `Admin\Support\AdminUserRules`, asked by
the Actions inside their transaction with the rows locked:

- Nobody changes their own role, switches themselves off or deletes themselves.
- The last active super admin cannot be demoted, switched off or deleted.
- Nobody gives, or edits an account that holds, a role that can do more than their own. This matters only
  if another role is ever given `admins.manage`.
- A person named on any record is switched off, not deleted (`AdminUserTableRepository::NAMED_IN`).

**Open sign-ins:** the role is read from the database on every request. `EnsureAdminSessionIsCurrent` signs
out, at the next click, anyone switched off or whose password was changed.

**No import:** a sheet would create sign-ins nobody checked and would hold passwords. The export has name,
email, role, last sign-in and status only.

**Passwords:** typed by the super admin on the form, as the `florex:admin:create` command does. Nothing is
emailed, so the person is told their password in some other way.

## D25 - Change log: what it holds, and what it does not (25-12-2026)

**Decided:** one append-only table, `audit_logs`, with a row for each changed field: when, who, what kind,
which record, which field, old value, new value. Kinds: price (price and MRP), stock, settings, admin users,
customers (approval, and account disabled or enabled). Only a super admin reads it (`audit.view`); nobody can
edit, delete or import a line.

**How:** the Action that makes the change calls `Admin\Actions\RecordAuditAction` inside its own
transaction, so forms, row switches and imports are all covered and a rolled-back change leaves no line.
Unchanged values are dropped before anything is queried. One Action makes one insert.

**Never stored:** the value of a password setting (mail password, WhatsApp API key) or of a staff password -
`AuditEntry::secret()` has no way to receive it; Razorpay keys are in `.env`. A customer is "Customer 12",
with a link to their page, and the message staff wrote is left out.

**Values are text as an admin reads them** (`₹300`, `On`), not raw columns: they are for reading, and a
setting's type or a role's name may change later. This is why a price here is not integer paise.

**Not in this log, because they already have their own history with who and when:** order cancellations,
rejections and refunds (`order_status_history`, and `refunds.processed_by` since D26), delivery assignments and attempts. Stock taken
or returned by an order is not a staff edit; the stock history records it (D27).

**Consequence:** `audit_logs.admin_user_id` is `restrictOnDelete`, so a person who changed anything can only
be switched off.

## D-22a - Product questions: who asks, who publishes (25-12-2026)

The document says customers can post questions, support answers and admin moderates. It does not say which customers.

- **Any signed-in customer may ask**, approved or not: the document closes only prices, cart and purchasing to
  an unapproved account, and reviews already work this way.
- **Only staff answer**, once per question. Customers do not answer each other.
- **Nothing is public until staff publish it**, with or without an answer. Customer support may publish too
  (`catalog.questions`): one person can then finish a question.
- Public names are first name and last initial.

## D-22b - Reports (25-12-2026)

- A review, a question or an answer can be reported, once per customer, by any signed-in customer, with a reason.
- **Reporting hides nothing.** Otherwise a few accounts could remove any review. Staff take it down or keep it.
- Decided by whoever moderates reviews (`catalog.reviews`).
- Staff get one email per reported item (point 23); the reporting customer gets no message.

## D-24a - Search engines never see a price (25-12-2026)

The document says public schema must not expose approval-restricted prices. So:

- The `Product` structured data has no `offers` block, for anyone, not only for guests. Google may then show
  the rating and picture but no price line; that is the cost of hidden prices.
- Search results, account, cart, checkout, order and sign-in pages are `noindex` and not in the sitemap. They are
  not blocked in robots.txt, because a blocked page's `noindex` is never read.
- The sitemap is one file, not cached, up to 50,000 addresses.

## D-24b - Google Analytics asks first (25-12-2026)

"Subject to consent" is read strictly: nothing is loaded from Google until the visitor accepts, and they can
change the answer later. Visitors who decline are not counted. `apply_coupon` is our own event name: Google
has none for coupon use. Google signals and ad personalisation are off.

**Rejected:** Google's consent mode with cookieless pings (it contacts Google before an answer) and a server-side
feed (it would count everybody, consent or not).

## D-25a - Wishlist to cart, category text, coupon banner (25-12-2026)

- **Move to cart** adds one of the option whose price the wishlist shows, and removes the product from the
  wishlist ("move" in the document). A product that cannot be bought keeps only "View product".
- **Category SEO fields are back on the category form.** They were left off on 18-12-2026 to keep it short, but
  the document asks for SEO content on category pages, and the owner must be able to write it. All are optional.
- **The coupon banner checks the coupon.** Showing a code the checkout would refuse is worse than no banner.

## D-19a - Products: quantities, archive, labels, price filter (28-12-2026)

- **Minimum quantity and step sit on the variant**, next to its unit, price and stock. Allowed: the minimum, then
  whole steps. Both go up to 99, the shop's old limit for one line. Less free stock than the minimum is out of stock.
- **Archive** is always possible and hides the product everywhere; restore brings it back off sale, so nothing goes
  live by accident. A duplicate is off sale with stock 0.
- **The schedule** is on sale from / until. Outside it the page is a 404 and nothing can be bought.
- **Labels** are ticked by staff, not worked out from sales. "Featured" stays separate.
- **A changed page address breaks old links.** No redirects are kept; the form says so.
- **The price filter is for approved customers only.** For others the server ignores it, because results filtered
  by price would give the hidden prices away.

## D-20a - Booking rules in one place (28-12-2026)

- `BookingRules` decides every date and slot; screens and the API only show its answer.
- **After the cut-off, an order counts as placed the next day**, for the shop's notice and a product's lead time.
- A product's lead time is not added to the shop's notice: the longer of the two applies.
- **Hours of notice** are counted to the start of the slot, on top of the notice in days.
- **Products for some dates**: any date, only the listed dates, or every date except them. Every product in the
  cart must suit the date.
- Rules apply to an admin reschedule too. Closing a slot or a weekday never touches orders already booked.

## D-21a - Coupons: what they cover (28-12-2026)

- **Customer groups are the two account types**, Individual and Business; FLOREX has no other groups.
- **The discount and the minimum count only the products covered**, and only their tax goes down.
- **"Combining with offers" means offer prices**: a product sold below its MRP. An offer collection gives no
  discount itself. A coupon that does not combine skips those products and still works on the rest. Existing
  coupons combine, as before.
- **Draft** is separate from off: switching a draft on publishes it.
- The maximum-discount cap stays out (owner, 18-12-2026), though the document lists it.

## D-23a - Marketing only after a yes (28-12-2026)

The app's two offer switches (push, email) were **on** by default. A default is not consent, so they are now off
until the customer turns them on, and the saved ones were set to off: nobody can tell which were a real choice.
The website uses the same two switches: Account Details, and an unticked box at sign-up (email only).

- Every marketing email has an unsubscribe link that needs no sign-in, and mail programs' own one-click button.
- Order, payment, refund and question messages are not marketing and cannot be switched off.

## D-23b - Who is told what (28-12-2026)

- **Payment failed: once per order**, however many attempts fail. A late payment says the order is not going ahead
  and that FLOREX will contact the customer; it promises no refund, because staff decide that.
- **Refund asked** is sent only when staff start a refund by themselves. A cancelled or rejected order already says it.
- **Processing** is told to the customer; quality check, packed and delivery assigned are not.
- **Staff are not told of a cancellation they made themselves**, only of the customer's, or of a customer asking for one.
- **A question's answer is sent once**, when it is public. A question published without an answer sends nothing, and
  one turned down sends nothing.

## D-23c - Campaigns (28-12-2026)

- **Push and email only**: the two ways a customer can say yes to. SMS needs DLT templates, and bulk WhatsApp could get
  the number that sends the sign-in codes blocked.
- **Approved, active customers only**: staff may write a price in the text, and an unapproved customer must not see one.
- Everybody who said yes; no groups and no schedule, which the document does not ask for.
- Same ability as coupons and offers (`offers.manage`: Super admin, Manager).
- 50 customers a minute, so order messages keep going first.

## D-26a - Links that open in the mobile app (25-12-2026)

**Decided:** ordinary website addresses, not a private `florex://` scheme, which any other app could claim.
The app takes product, category, offers, shop and "my orders" pages. Staff pages, checkout, payment, policies
and account deletion stay in the browser.

**Rules:** only https and this site's own host; only the path is read, so a link can carry no token or code;
an order link asks a guest to sign in, and the API answers 404 for somebody else's order; no link leads to
checkout; prices follow the approval rules as on every other page.

**How:** `Content\Support\AppLinks` serves `/.well-known/assetlinks.json` and
`/.well-known/apple-app-site-association` from `.env`. Without the values both are a 404 and links stay in
the browser.

## D-26b - Push waits for two packages (25-12-2026)

Everything around it exists (device tokens, FCM sender, payload, tap-to-page map in the app). Receiving a
push on a phone needs `firebase_core` and `firebase_messaging`, which the owner must approve, and the
Firebase project files. Nothing pretends to work meanwhile: the app reports no token.

## D-26c - Intro screens and update prompt (25-12-2026)

**Intro:** up to three screens, shown once per phone, worded in the admin under **Mobile app** settings
(`app.intro_*`, public group `app`). Can be skipped, and switched off.

**Update:** below `APP_MIN_VERSION_*` the app is blocked until updated; below `APP_LATEST_VERSION_*` a line
on Home suggests it. The button opens `APP_STORE_URL_*` and only a Google Play or App Store address.

## D-27a - What deleting an account removes (28-12-2026)

Both stores require deletion inside the app, and Google Play also wants a web link: `/delete-account`.
The customer confirms with a code sent on WhatsApp to the account's own number.

**Refused** while an order is under way, a payment is waiting or a refund is not finished
(`ACCOUNT_HAS_OPEN_ORDERS`): the contact details are still needed.

**Erased, straight away:** name, mobile number, email, photo, addresses, cart, wishlist, sign-in codes, app
sessions, registered phones, notifications, contact messages from that number, reviews and questions not
published, staff notes about the customer, the name, phone and street address on past orders, the receiver's
name and remarks on deliveries, and payer details in stored Razorpay messages.

**Kept, for accounts and tax:** orders with items, amounts, area, city, district, state and PIN; payments,
refunds and coupon use; the change log; the business name and GSTIN of a business that has paid. Published
reviews and questions stay as "Deleted customer".

**The `users` row stays**, emptied and switched off, because orders point to it. The number is free: signing up
with it makes a new customer, who needs approval again. Staff cannot switch the old account back on.

**Rejected:** a waiting period (nothing in the document asks for one) and deleting the row (it would take the
orders with it or leave them without a customer).

## D-27b - Release signing (28-12-2026)

A release build without the owner's key stops with the reason. Before, it fell back to the debug key, which a
store refuses and which cannot be updated later. Keys, passwords, the Apple team id and Firebase files are
never in git; the app's ARCHITECTURE.md says where each goes.

## D-28a - Backups (28-12-2026)

**Decided:** one Artisan command from the existing scheduler, with mysqldump and PHP's own zip. No package, no shell script:
it works on cPanel hosting, and a failure reaches the staff alert email.

- Whole database and all uploaded images every night; images are kept for fewer nights because they are large and hardly change.
- A file counts only after it was read back. Old ones are deleted only after a good new one, and by days and weeks that
  have a backup, so a long failure never empties the folder.
- Not encrypted by the program: the folder is private to the server's user, and a lost key would make every backup
  useless. The weekly copy must stay in a private place.
- A backup folder inside a website folder is refused, not warned about.

**Rejected:** a backup package (needs the owner's yes) and a dump written in PHP (slow, and easy to get wrong).

## D-28b - Error emails (28-12-2026)

**Decided:** emails on the shop's own mailbox to the addresses of the other staff alerts, sent directly and not through the
queue, with grouping kept in files because the database may be what broke.

- An exception's message is never emailed: a failed query carries the customer's details in it.
- A stopped scheduler is noticed by the website, because nothing else runs then.
- A refund out of tries has its own email, daily until it is sent. The refund itself is not touched.

**Not covered:** server, database or mailbox completely down. That needs a checker outside the server; Sentry or similar
needs the owner's yes.

## D-15a - What counts as a sale (28-12-2026)

**Decided:** a sale is an order that was paid and not given back, at its full total, on the day it was ordered. One rule,
`Orders\Support\SaleRule`, for the dashboard and every report.

- A cancelled or refunded order leaves the sales as soon as it is cancelled, and is shown beside them as given back.
- Test orders (D23) are never added to real ones; each report can show them alone.
- What FLOREX took is for Super admin, Manager and Finance manager (`sales.view`). Other roles see counts without money.
- PDF reports are not built (optional in the scope document).
