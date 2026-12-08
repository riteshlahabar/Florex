# Storefront Design Source

The storefront design comes from `FLOREX.zip`, a complete clickable HTML prototype
supplied by the client.

## Contents

| Path | What |
|---|---|
| `index.html` | Homepage |
| `pages/` | 22 inner pages |
| `css/style.css` | Shared site styling, 23 KB |
| `css/pages.css` | Inner-page styling |
| `css/shop.css` | Shop page styling |
| `js/main.js` | Homepage interactions |
| `js/shop.js` | Shop filters and sorting |
| `js/pages.js` | Inner-page interactions |
| `images/` | Logo plus 9 flower photographs, `.webp` |

Total about 729 KB.

## Important: this is hand-written CSS, not Tailwind

The prototype uses its own stylesheet, not a utility framework. The Laravel skeleton ships
Tailwind 4, but **Tailwind is kept out of storefront pages** - loading it alongside the
prototype CSS would collide on resets and base element styles.

The three CSS files move into `resources/` and are bundled by Vite unchanged. The design is
preserved rather than reinterpreted.

## How the assets are used

| Prototype | Destination |
|---|---|
| `images/*.webp` | `public/images/florex/` plus the media library for editable ones |
| `css/*.css` | `resources/css/` via Vite |
| `js/*.js` | `resources/js/` via Vite, progressively replaced by Livewire where interactivity needs server state |

## Prototype notes that became requirements

The prototype README lists what needs a backend: authentication, OTP, stock, cart
persistence, PIN validation, date and slot capacity, payment verification, orders and
notifications. Every one of those is a phase in this build.

## December 2026 prototype update

The client updated the prototype before handover:

- Product prices made **public** across homepage, shop and detail
- The **customer-approval workflow was removed** from shopping
- Product detail upgraded with gallery, variants, PIN entry, offers and reviews
- Checkout redesigned with customer details, scheduling, coupon and prepaid options

## Dead remnants not carried over

| Remnant | Why dropped |
|---|---|
| `pages/all-pages.html` | Prototype navigation index |
| The PROJECT PAGES mega-menu | Prototype navigation scaffolding |
| `pages/approval-status.html` | The approval workflow was removed |
| Sort labels reading *Approved only* | Same - prices are public now |
| Demo credentials `demo@florex.com` | No passwords; an emailed one-time code instead |

See [D12](../00-overview/decisions.md).

## Design deviations

### Auth screens

Forced by the auth decision: the prototype `login.html` and `register.html` are
email-and-password forms. Since auth is an emailed one-time code, those become an address
screen and an OTP entry screen, styled in the FLOREX visual language.
See [D4](../00-overview/decisions.md).

### The 20% type scale is baked into the CSS

The prototype renders its text 20% larger than its stylesheet declares. It achieved that
with a script at the bottom of `js/main.js` that waited for load, walked every element
with a direct text node, read its *computed* font size and wrote `size * 1.2` back as an
inline style.

That script was **not** carried over. Instead every `font-size` declaration in the three
ported stylesheets is multiplied by 1.2 — `15px` becomes `18px`, `10px` becomes `12px`,
and so on through all 61 declarations.

The two are equivalent, because every font size in the prototype is `px` and there is no
`rem` or `em` anywhere: an element either declares its own size or inherits `body`'s, and
scaling the declarations scales both cases identically.

Baking it in is better in three ways the runtime version could not be:

| Runtime DOM walk | Baked into CSS |
|---|---|
| Text paints at the declared size, then jumps 20% larger on load | Correct on first paint |
| Writes an inline style on nearly every element, which nothing can override | Normal cascade, fully overridable |
| Re-walks the DOM on every page, and misses anything rendered later by Livewire | Costs nothing, applies to all markup |

The transform is recorded at the top of `resources/css/storefront.css`. Re-porting the
prototype CSS means re-applying it.

### Prototype JS kept only where it is purely visual

`js/main.js` and `js/shop.js` held a hardcoded product array, a client-side price map and
client-side filtering. None of that was carried over — the catalogue is server-rendered and
filtering, sorting and paging are server-side, so the result count, the sort and the
pagination always describe the same query. What survived is the genuinely visual behaviour,
rewritten as focused modules under `resources/js/storefront/`: hero slider, product
gallery, accordion, filter drawer, toast, and the form-error scroll.
