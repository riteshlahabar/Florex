# Cuba Admin Integration

The admin design comes from the Cuba template supplied by the client at
`Cuba design/laravel.zip`.

## What is in the archive

```
laravel.zip  (140 MB)
  laravel/starter-kit/        minimal Laravel 11 skeleton, 22 views
  laravel/cuba-laravel.zip    the full admin, 4,061 files
```

Also present: `Cuba design/tailwind/` with HTML and Angular Tailwind variants. **Not
used** - the Laravel edition is the one the client chose.

## Stack

Blade plus **Bootstrap 5** and SCSS compiled through Vite. Not Tailwind.

Layout at `resources/views/layouts/simple/master.blade.php` with partials for head, css,
header, sidebar, footer and scripts. The sidebar is 712 lines of demo menu.

## What is taken (as built)

| Taken | Where it lives | Left behind |
|---|---|---|
| Layout markup from `layouts/simple/*` (loader, page-wrapper, header, sidebar, `page-title` + breadcrumb, footer) | `resources/views/components/admin/layout`, `header`, `sidebar` | 39 demo `admin/` views |
| Page markup: Cuba cards (`card-header` h5 + `f-m-light`, `card-body`), `form-control` / `form-select` / `form-check form-switch`, `btn btn-*`, `table table-hover` with `thead.bg-primary`, `badge badge-light-*`, `alert alert-light-*`, `pagination-primary`, `widget-1` stat cards, `login-card` sign-in | every view under `resources/views/admin/` plus `components/admin/card`, `field`, `widget`, `messages`, `import-form` | |
| SCSS from the **full** kit (`cuba-laravel/public/assets/scss`, `@use` modules): base, utils, the components, pages `helper` / `login` / `dashboard_default` / `page`, layout, themes `update` / `responsive`, and the `:root` custom properties | `resources/scss/admin/cuba/` | demo page partials, dark / RTL / box / customizer themes |
| Images the compiled partials need (`login_bg.jpg`, `widget-bg.png`) | `resources/scss/admin/cuba/images/` | 1,300+ demo images |
| JS: jQuery, Bootstrap bundle, feather, simplebar, config, sidebar-menu, script | `public/admin/cuba/js/` | every other plugin |
| SVG icon sprite | `public/admin/cuba/svg/icon-sprite.svg` | `pug/` sources |

Cuba's SCSS is unchanged except: `$primary-color` in `utils/_variables.scss` and the
`--theme-default` family in `themes/_root.scss` carry the FLOREX brand colour (the way Cuba's
own `color-1..6` themes recolour it); two invalid rules that break the minifier were removed
(a `::selection` nested under `:after` in `_switch.scss`, a `var(var(..))` tagify variable).

`_florex.scss` restyles no Cuba component - only logo sizing, the header initials avatar,
the `aria-invalid` error border and the scroll-to-first-error highlight.
Of 3,538 asset files, a small fraction is needed. Pruning is deliberate - carrying 145 MB
of demo assets into the repository would be careless.

## Dependencies deliberately not installed

Cuba targets Laravel 12 and ships:

| Package | Why not |
|---|---|
| `yajra/laravel-datatables ^12` | Will not install cleanly on Laravel 13.45 |
| `prettus/l5-repository` | The global standard requires hand-written Repositories |
| `laravel/ui` | Auth is an emailed one-time code, not scaffolded |
| `webpatser/laravel-countries` | Single city, Nashik only |

Tables use **Livewire** instead. See [tables.md](tables.md) and
[D2](../00-overview/decisions.md).

`spatie/laravel-permission` is **not** used: roles are a fixed enum ([D14](../00-overview/decisions.md)).

## Vite wiring

Cuba expects `@vite(['public/assets/scss/style.scss'])`. The SCSS lives in
`resources/scss/admin/` and `style.scss` is a second entry in `vite.config.js`, compiled
by the `sass` dev package. Views use Cuba class names directly; `_florex.scss` adds only FLOREX specifics.

Storefront and admin bundles stay **separate** - the admin loads Bootstrap, the storefront
loads the FLOREX stylesheet, and neither loads the other.

## Sidebar

The 712-line demo sidebar is replaced by FLOREX navigation from `config/admin-nav.php`
(`Admin\Support\AdminNavigation` building `Admin\Data\NavItem`s): each item has an ability check, an
`icon` from Cuba's sprite (tested to exist) and the Dashboard item carries the live new-orders badge.

## No Filament

Per [D1](../00-overview/decisions.md), Filament is not used. Cuba is the admin design, and
Filament ships its own Tailwind build that would conflict.
