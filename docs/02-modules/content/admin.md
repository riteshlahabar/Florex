# Content - Admin Screens

The largest area of the admin, because the storefront is fully admin-managed. If a
customer can read it, there is a screen here for it.

## Site settings

**Settings is a sidebar sub-menu (18-12-2026):** the Settings item has an arrow and opens one
item per visible group - Company profile, Alerts and reminders, Delivery, Email account, Orders,
Search engines, Social media, Stock alerts, Top announcement bar, WhatsApp. Import and export is at
`/admin/content/settings/import-export`, linked from every group page. The open group is
highlighted. `/admin/content/settings` redirects to the first group. The sub-menu comes from
`Content\Support\SettingsNavChildren`, named as the item's `children` in `config/admin-nav.php`.

**Company profile** (group `brand`): brand name, tagline, logo, browser tab icon, footer text,
copyright; then phone, email, WhatsApp; then the business address in the standard format -
Address, Area/Locality, City/Village, Landmark, District, State, PIN code. Two columns; brand
name, phone, email, address, city, district, state and PIN code are required (red asterisk,
`SettingRules::REQUIRED`, a message naming the field).

**Hidden settings** (`Content\Support\SettingVisibility`): `HIDDEN` groups - Cart, Checkout, Contact
(delivery-area text and contact form topics), Error pages, Product reviews, Shop page, Sign-in
codes - have no sidebar item and their URLs are 404. `PARTLY_SHOWN` groups show only the settings
named there (25-12-2026):

| Group | Shown | Limits |
|---|---|---|
| Delivery | minimum notice, book ahead up to, default delivery charge, free delivery from | days 1-365; first three required |
| Orders | time to pay online, minimum order amount, cancellation cut-off | 1-1440 minutes; 0-8760 hours; first and last required |
| Search engines | default page title (homepage), default page description (pages without their own), sharing picture | - |
| Alerts and reminders | staff alert emails | comma-separated, each a valid address (`App\Support\Rules\EmailList`); blank sends none |

**Google Analytics** (group `analytics`): the measurement ID (`G-...`; blank switches it off) and the words of
the cookie question ([google.md](../../06-integrations/google.md)). **Product questions** (group `questions`):
the words of the question form and the report page.

Anything hidden is also left out of the settings list, the export and the import. The values and
defaults keep working. Add a key to `PARTLY_SHOWN`, or take a group off `HIDDEN`, to bring it back.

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

**Banner-wise text (18-12-2026):** each banner, saved or newly chosen, is a card - photo with
left / right and x on the left, then Title | Subtitle, Button text | Button opens (A product /
A category / Another page) and, under it, a searchable Product dropdown (name or SKU, 20 results),
a searchable Category dropdown or the Link field (site path like `/shop` or an https address,
`SafeLink`). Prefilled from the saved banner; a saved `/product/{slug}` or `/category/{slug}` link
comes back picked. Button text and destination go together (per-field messages). An empty title or
subtitle shows the section's. After a refused save the cards return as typed; a new one keeps its
text and asks for its photo, and the next files chosen fill those cards in order. Posts
`banner_text[id][...]` and `new_banner_text[n][...]` (`HomeSectionBannerTextRules`); views
`home/banner-card.blade.php`, scripts `home-banner-cards.js` and `banner-link-picker.js`; search
`GET admin/content/home/link-targets?type=product|category&q=` (`BannerLinkSearchController`).
A picked product or category is stored as its page path in `banners.cta_link`, so the storefront
and the API are unchanged.

**Mobile image per banner (18-12-2026):** each card, saved or new, has **Mobile image (optional)** -
a small preview of the current one, a file input, the hint "Portrait, best at 800 × 1000 px" and,
on a saved banner with one, **Remove mobile image**. Posted in the card (`banner_text[id][mobile_image]`,
`banner_text[id][remove_mobile_image]`, `new_banner_text[n][mobile_image]` with the n-th file),
validated like the desktop image (`HomeSectionBannerMobileRules`, `ImageStore::rules`, per-field
messages); a mobile image on a new card without its banner image is refused. After a refused save
each card that had one shows "Please choose this mobile image again." (`mobile_photos_again`).
View `home/banner-mobile-field.blade.php`. Phones (≤ 767 px) get it through the slider's `<source>`;
the API's `mobile_image` falls back to the desktop image.

**Product carousel (18-12-2026):** the SKU box is gone. "Products shown" (featured, newest, on
offer, hand-picked, from categories), then a searchable Categories dropdown and a searchable
Products dropdown listing the chosen categories' products (all when none), chips in the order
picked. This is the shared `Catalog\Http\Livewire\Admin\CatalogPicker` (also the offer form's);
the carousel's subclass is `Content\Http\Livewire\Admin\HomeCarouselPicker`, posting
`config[selection]`, `config[category_ids][]`, `config[product_ids][]` (the keys the resolver
reads). A config saved with `product_skus` opens with those products chosen.

**FAQ block (18-12-2026):** side card heading / text, how many on the homepage, and the
**Questions** list - the site's FAQs: Question, Group on the FAQ page, Answer, Active switch,
up / down, remove, "+ Add a question" (`home/faqs-field`, `home/faq-row`,
`public/admin/js/home-faqs.js`). Saved by `SyncFaqsAction` in the section's transaction.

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

Linked in the sidebar under Content for `content.manage` (removed 18-12-2026, back 25-12-2026).

## Pages

List: title, published, updated. Form: title, rich-text body, published, SEO. The slug comes
from the title, stays the same on rename and is not shown.

Seeded: about, contact, delivery, policies.

## FAQs

No separate screen since 18-12-2026: the FAQs are edited on the homepage **FAQ block** section
form (see Homepage builder). The FAQs menu item, `FaqController`, `FaqsTable`, `FaqImporter`,
`FaqRequest` and `SaveFaqAction` were removed.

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
  (`UpdateContactSubmissionAction`, needs `enquiries.manage`), which records who
  handled it. Internal notes are not built (no column for them).
- Setting names, descriptions and group headings come from `Content\Support\SettingLabels`; a new
  setting needs an entry there. Keys stay in the database and in export/import files only.
- `SaveSettingsAction` puts every changed setting in the change log, from the form and the sheet; a
  password setting is logged as changed, without its value.
- The settings seeders add missing rows only, so re-running one keeps the owner's edits.
- Notification templates have no screen yet.
