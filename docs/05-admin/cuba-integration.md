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
| Layout markup from `layouts/simple/*` | `resources/views/admin/layout.blade.php`, `components/admin/header` and `sidebar` | 39 demo `admin/` views |
| SCSS: Bootstrap 5.3, variables, mixins, base, components, layout (header, sidebar, footer, grid), themes (update, responsive) | `resources/scss/admin/` | 66 demo page partials, the switch partial |
| JS: jQuery, Bootstrap bundle, feather, simplebar, config, sidebar-menu, script | `public/admin/cuba/js/` | every other plugin |
| SVG icon sprite | `public/admin/cuba/svg/icon-sprite.svg` | 1,311 demo images, `pug/` sources |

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
by the `sass` dev package. `_florex.scss` maps FLOREX's brand colour onto Cuba's palette.

Storefront and admin bundles stay **separate** - the admin loads Bootstrap, the storefront
loads the FLOREX stylesheet, and neither loads the other.

## Sidebar

The 712-line demo sidebar is replaced by FLOREX navigation from `config/admin-nav.php`
(`Admin\Support\AdminNavigation` building `Admin\Data\NavItem`s): each item has an ability check, an
`icon` from Cuba's sprite (tested to exist) and the confirmation queue carries a live badge.

## No Filament

Per [D1](../00-overview/decisions.md), Filament is not used. Cuba is the admin design, and
Filament ships its own Tailwind build that would conflict.
