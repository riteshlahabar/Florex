# Content - Actions

**Built in phase 1:** the whole read side below - `GetSettingsAction`, `GetMenuAction`,
`GetHomeSectionsAction`, `GetPageAction`, `GetFaqsAction` - with
`SettingsRepository`, `MenuRepository`, `HomeSectionRepository`, `PageRepository` and
`BannerRepository` behind them. The write side is phase 4 and `SubmitContactFormAction`
is phase 2.

## Read side - cached except where noted

### `GetSettingsAction`
`handle(): array<string, string|null>`

The full settings map, cached under `settings.all`. A `setting()` helper reads from it so
Blade and Actions never query directly.

### `GetMenuAction`
`handle(MenuLocation $location): Collection`

Active top-level items for a location with their active children, ordered, cached per
location. `MenuLocation` is an enum: `header`, `footer_account`, `footer_explore`,
`footer_service`. An unconfigured location returns an empty collection rather than
failing, so a missing menu never takes down a page.

### `GetHomeSectionsAction`
`handle(): Collection`

Active sections in order, cached. Each row carries its `type` and its raw `config` JSON,
**unresolved**. Use this only when the section rows themselves are what you need - to
render the homepage, use `ResolveHomeSectionsAction` below.

### `ResolveHomeSectionsAction`
`handle(bool $skipEmpty = true): Collection<ResolvedHomeSection>`

**The one place a section's `config` becomes real rows.** The storefront and the Flutter
home screen both render from this, so the two clients cannot disagree about what the
homepage contains - resolving once in a Blade view composer and again in an API Resource
is exactly the "web and app disagree" failure the Action layer exists to prevent, and a
sixth carousel mode would then be three changes instead of one.

Wraps `GetHomeSectionsAction` rather than replacing it.

`Content\Data\ResolvedHomeSection` (readonly) carries `id`, `type`, `title`, `subtitle`,
`config` - the raw JSON untouched, because layout keys like `columns` and `button_label`
are the consumer's business - and `items`, the resolved rows.

| Type | `items` resolves to | From `config` |
|---|---|---|
| `hero_slider` | live `Banner`s, in the admin's order | `banner_ids`; empty = every live banner |
| `category_grid` | `Category` tree rows | `category_ids`; empty = the whole menu tree |
| `product_carousel` | `Product`s | `selection` = `manual` / `category` / `featured` / `newest` / `offer`, plus `limit` |
| `testimonials` | approved `Review`s by rating | `limit` |
| `cta_strip`, `usp_badges`, `rich_text` | empty - the config *is* the content | — |

Defensive choices worth knowing:

- An unrecognised `selection` falls back to `featured`. A typo in an admin config must
  not blank out the homepage.
- `limit` is clamped to 1-24, so a bad value cannot pull the whole catalogue.
- A named banner that is outside its schedule still stays out: `BannerRepository` decides
  liveness against the clock, and this only orders what it returns.
- Sections that resolve to nothing are dropped by default - an empty carousel, or
  testimonials on a fresh install with no approved reviews. Pass `skipEmpty: false` to
  keep them, which is what the phase 4 admin preview will want.

`HomeSectionType::resolvesItems()` is what separates the two groups, so a self-contained
section is never mistaken for an empty one.

> **Module direction:** this Action reads `Catalog`'s `ProductRepository`,
> `CategoryRepository` and `ReviewRepository`. Content owns the homepage composition, so
> the dependency points Content → Catalog and never back. Catalog must not learn about
> home sections.

### `GetPageAction`
`handle(string $slug): ?Page`

A published page by slug, cached per slug. Note the column is **`is_published`**, not
`is_active`. Returns **null** rather than raising - the caller decides between a 404 page
and an error envelope.

### `GetFaqsAction`
`handle(): Collection` - active FAQs keyed by category string, each group in its own sort
order, cached.

### Live banners (`BannerRepository::activeForSlider`)
`GetBannersAction` was removed 18-12-2026 (only tests called it); the home slider reads
the repository through `ResolveHomeSectionsAction`. Active banners whose `starts_at`/`ends_at` window covers now,
ordered. A null bound means "no bound", so an unscheduled banner is always live.

**Deliberately not cached.** A banner scheduled to start at noon has to actually appear
at noon; caching it forever would hold yesterday's slider. Do not wrap it in a cache or
a caching view composer.

## Write side - each invalidates its own cache key

`UpdateSettingsAction`, `CreatePageAction`, `UpdatePageAction`, `CreateFaqAction`,
`UpdateFaqAction`, `ReorderFaqsAction`, `CreateBannerAction`, `UpdateBannerAction`,
`CreateHomeSectionAction`, `UpdateHomeSectionAction`, `ReorderHomeSectionsAction`,
`CreateMenuItemAction`, `UpdateMenuItemAction`, `ReorderMenuItemsAction`.

Each invalidates **only** its own key. No blanket `cache:clear` on save - that would flush
unrelated keys and cause a thundering herd.

## `UploadMediaAction`

- Validates mime and size against an allow-list - **never** trusts the client extension
- Stores on the configured disk, records dimensions
- Generates responsive variants
- Returns the `media` row

Unvalidated uploads are on the security checklist. An image field accepts images only.

## `DeleteMediaAction`

Refuses to delete media still referenced by a product, banner, category or page, listing
what references it.

## `SubmitContactFormAction`

`handle(string $name, string $contact, string $topic, string $message, ?string $orderNumber = null): ContactSubmission`

Public. Stores the submission as `new` for the admin queue, via
`ContactSubmissionRepository`.

**Note the column names** - the table is `name`, `contact`, `topic`, `order_number`,
`message`, not a name/email/phone/subject set. `contact` is a single reply-to field: the
form asks for a phone number *or* an email, not both.

The topic is validated against the admin-editable **`contact.topics`** setting rather
than an enum, because the list is content. A topic that is not on the list is refused
rather than stored, so nothing posting straight at the endpoint can use the admin queue
as a free-text field. `offeredTopics()` exposes the list for rendering the select.

An unconfigured or empty `contact.topics` accepts anything rather than refusing every
message - a missing setting must not silently break the contact page.

Rate limiting belongs to the API/web layer, not here. After storing it dispatches
`Content\Events\ContactFormSubmitted` (after commit), which Notifications turns into the
`admin.contact.submitted` alert.

`handled_by` and `handled_at` are not mass assignable - only an admin action sets them.

## `SeedPrototypeContentAction`

The seeder behind **D6**. Loads the prototype exact copy, images, menus, banners, home
sections, pages and FAQs, so a fresh install renders identical to `FLOREX.zip` while every
word stays editable.

## `CountNewEnquiriesAction`

Contact enquiries still `new`; read by the admin dashboard and sidebar badge.

## `Support\ContactTopics`

`offered()` - the `contact.topics` setting without blanks. Shared by the contact page,
`ContactRequest` (rules are method-injected) and `SubmitContactFormAction`, which used to
expose this as a second public method.

## Version gate

`Http\Controllers\Api\AppVersionController` (moved from `app/Http` 18-12-2026) serves
`GET /api/v1/app/version`; the route is in `routes/api/v1/content.php`.
