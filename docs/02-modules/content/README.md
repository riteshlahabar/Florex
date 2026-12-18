# Content Module

Namespace `Florex\Content`.

The module that makes the storefront **fully dynamic**. Every string, image, link, menu
item, banner and page the customer sees is a row owned here.

## Responsibility

- `settings` - every site-wide value, cached
- `pages` - about, contact, delivery, policies as CMS pages
- `faqs` - the FAQ page
- `banners` - the slides of a banner slider section, owned by that section
- `home_sections` - the typed, orderable homepage composition
- `menus` and `menu_items` - header and footer navigation
- `media` - the upload library backing every image
- `contact_submissions` - enquiry form inbox
- `notification_templates` - editable per event per channel

## Not its responsibility

- Products and categories (`Catalog` - though home sections *reference* them)
- Sending notifications (`Notifications` renders the templates stored here)

## Key rules

**No hardcoded copy in storefront Blade.** If a customer can read it, an admin can edit it.

**Seeders load the prototype copy and images**, so a fresh install renders identical to
`FLOREX.zip` rather than blank. Dynamic does not mean empty.

**The API serves the same content**, so the Flutter home screen is admin-driven too. One
content source, two clients.

**Caching is mandatory** - see [caching.md](../../01-architecture/caching.md). Uncached,
one page render becomes hundreds of queries.

## Homepage composition

A fixed set of section types, each configurable, toggleable and reorderable - not a
free-form page builder. The client can reorder and retitle, but cannot break the layout.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
