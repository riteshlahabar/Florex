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

## What is taken

| Taken | Left behind |
|---|---|
| `layouts/simple/*` partials | 39 demo `admin/` views |
| `public/assets/scss/` | 1,311 demo images |
| `public/assets/css/` | 25 `ecommerce/` demo views |
| `public/assets/js/` (plugins actually used) | `pug/` sources |
| `public/assets/fonts/` and icon packs | Demo dashboards, charts, email templates |
| Colour themes (`color-1.css`) | |

Of 3,538 asset files, a small fraction is needed. Pruning is deliberate - carrying 145 MB
of demo assets into the repository would be careless.

## Dependencies deliberately not installed

Cuba targets Laravel 12 and ships:

| Package | Why not |
|---|---|
| `yajra/laravel-datatables ^12` | Will not install cleanly on Laravel 13.45 |
| `prettus/l5-repository` | The global standard requires hand-written Repositories |
| `laravel/ui` | Auth is Firebase phone OTP, not scaffolded |
| `webpatser/laravel-countries` | Single city, Nashik only |

Tables use **Livewire** instead. See [tables.md](tables.md) and
[D2](../00-overview/decisions.md).

`spatie/laravel-permission` is kept - admin roles need it.

## Vite wiring

Cuba expects `@vite(['public/assets/scss/style.scss'])`. The SCSS moves to
`resources/scss/admin/` and is registered in this project `vite.config.js` as a second
entry point alongside the storefront bundle.

Storefront and admin bundles stay **separate** - the admin loads Bootstrap, the storefront
loads the FLOREX stylesheet, and neither loads the other.

## Sidebar

The 712-line demo sidebar is replaced by FLOREX navigation driven by a config array, with
permission checks per item and a live badge for the order confirmation queue.

## No Filament

Per [D1](../00-overview/decisions.md), Filament is not used. Cuba is the admin design, and
Filament ships its own Tailwind build that would conflict.
