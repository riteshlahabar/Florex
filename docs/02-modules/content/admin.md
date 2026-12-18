# Content - Admin Screens

The largest area of the admin, because the storefront is fully admin-managed. If a
customer can read it, there is a screen here for it.

## Site settings

Grouped tabs: Brand, Top strip, Contact, Social, Delivery, Shop, Checkout, SEO, Cart,
**Mail** and **OTP**.

Image settings upload on the form; there is no media library. Money settings accept rupees and store paise.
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

Add a section by choosing a type: banner slider, category tiles, product carousel, CTA strip,
customer reviews, text block, FAQ block. Each type opens its own form, laid out in two
columns (title | subtitle, then the type's fields; the banner uploader, category checkboxes
and long text span the row). There is no order field: a new section goes last.

**Banner slider (18-12-2026):** Title, Subtitle, **Upload banners** (several at once, previews,
x to remove, left / right to reorder, at least 1 and at most 10, "choose again" after a
refused save - `home/banners-field.blade.php` + `public/admin/js/home-banners.js`) and
**Seconds per slide** (2-30, default 5). Banners belong to their section; the separate Banners
screen and menu item were removed.

**Category tiles:** a checkbox per category (an "Off" tag on switched-off ones); the ones the
homepage shows now come ticked, in their order.

**List rows:** order with up / down arrows, the standard Active / Inactive switch, edit and
delete icons. Delete removes the section and its own banner images (files another record
still uses are kept). The "Why-us badges" type was removed 18-12-2026.

Fixed types, so the client can reorder and retitle freely but cannot break the layout.
Includes a preview link.

## Menus

One screen per location: header, footer account, footer explore, footer service.
Drag-reorderable nested items with label, URL, active.

Replaces the prototype hardcoded nav and footer columns.

## Pages

List: title, published, updated. Form: title, rich-text body, published, SEO. The slug comes
from the title, stays the same on rename and is not shown.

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

- Settings, homepage sections (with their banners), menus, pages, FAQs and media are live under
  `routes/admin/content.php`; settings sit behind `settings.manage`. Every list is a
  Livewire table with CSV / XLSX / XLS export and an import that validates every row
  before saving any (`App\Support\Admin\Import\TableImport`).
- Ordering is by a sort-order number on each form, not drag and drop.
- Contact submissions are listed under **Customers > Messages**
  (`ContactSubmissionsTable`, `ContactSubmissionController`). Export only; the one
  write is moving a message between New, In progress and Closed
  (`UpdateContactSubmissionAction`, needs `customers.manage`), which records who
  handled it. Internal notes are not built (no column for them).
- Setting names, descriptions and group headings come from `Content\Support\SettingLabels`; a new
  setting needs an entry there. Keys stay in the database and in export/import files only.
- The settings seeders add missing rows only, so re-running one keeps the owner's edits.
- Notification templates have no screen yet.
