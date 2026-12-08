# Content - Admin Screens

The largest area of the admin, because the storefront is fully admin-managed. If a
customer can read it, there is a screen here for it.

## Site settings

Grouped tabs: Brand, Top strip, Contact, Social, Delivery, Shop, Checkout, SEO, Cart,
**Mail** and **OTP**.

Image settings use the media library. Money settings accept rupees and store paise.
Boolean settings are toggles. A `select` setting renders its allowed options rather than
a free text box, and a `password` setting renders empty with a "currently set / not set"
note - blank on save keeps what is stored.

**Mail** carries the SMTP credentials FLOREX sends on, including the sign-in codes, and
has a **Send a test email** button that reports the mail server's own error on failure.
The password is encrypted at rest and never rendered back. See
[mail.md](../../06-integrations/mail.md) and D18.

**OTP** carries the sign-in code's length, lifetime, resend cooldown and attempt cap,
plus the subject and body of the one email every customer reads. See
[authentication.md](../../03-api/authentication.md).

Razorpay credentials are **not** here - they live in `.env`. The screen shows only
whether they are configured.

## Homepage builder

The headline screen. A list of the homepage sections, drag-reorderable, each toggleable.

Add a section by choosing a type: hero slider, category grid, product carousel, CTA strip,
testimonials, USP badges, rich text. Each type opens its own config form.

Fixed types, so the client can reorder and retitle freely but cannot break the layout.
Includes a preview link.

## Banners

List: image, title, window, order, active. Form: image, title, subtitle, CTA text and
link, date window, order.

The date window lets a festival banner be scheduled in advance rather than published by
hand at midnight.

## Menus

One screen per location: header, footer account, footer explore, footer service.
Drag-reorderable nested items with label, URL, active.

Replaces the prototype hardcoded nav and footer columns.

## Pages

List: title, slug, published, updated. Form: title, slug, rich-text body, published, SEO.

Seeded: about, contact, delivery, policies.

## FAQs

List grouped by category, drag-reorderable. Form: category, question, answer, active.

## Media library

Grid with upload, search, alt-text editing and usage information. Deleting media still in
use is blocked, with a list of what references it.

## Contact submissions

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
export.

Columns: name, contact, topic, order number, received, status, handled by.
Filters: status, topic, date range. Detail view with status change and internal notes.

## Notification templates

One row per event and channel, with subject and body, available merge variables, active
toggle, and a send-test action. See
[notifications](../notifications/README.md).

## Guardrails

- Deleting a page referenced by a menu item warns first
- Disabling every home section warns that the homepage will be empty
- A section referencing a deleted category or product degrades gracefully rather than
  erroring on the storefront

## As built (05-12-2026)

- Settings, homepage sections, menus, pages, FAQs, banners and media are live under
  `routes/admin/content.php`; settings sit behind `settings.manage`. Every list is a
  Livewire table with CSV / XLSX / XLS export and an import that validates every row
  before saving any (`App\Support\Admin\Import\TableImport`).
- Ordering is by a sort-order number on each form, not drag and drop.
- Contact submissions are listed under **Customers > Messages**
  (`ContactSubmissionsTable`, `ContactSubmissionController`). Export only; the one
  write is moving a message between New, In progress and Closed
  (`UpdateContactSubmissionAction`, needs `customers.manage`), which records who
  handled it. Internal notes are not built (no column for them).
- Notification templates have no screen yet.
