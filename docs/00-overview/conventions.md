# Conventions

## Money - integer paise only

Store every monetary value as an **integer number of paise**. Never float, never decimal
column, never string.

```
INR 795    ->  79500
INR 1,095  ->  109500
INR 0.50   ->  50
```

- Column naming: `*_paise` (for example `price_paise`, `total_paise`, `discount_paise`).
- A cast converts to a money value object for display; formatting happens at the edge.
- **Prices live on the variant**, not the product.
- API responses expose paise as integers **and** a preformatted display string, so the
  Flutter client never does currency maths.

## Time

- Application timezone: **`Asia/Kolkata`**.
- **Store UTC in the database, display IST.**
- Delivery dates are calendar dates in IST - a date must never shift by a timezone bug.

## Date formats

| Context | Format | Example |
|---|---|---|
| Date | `dd-mm-yyyy` | `04-12-2026` |
| Date and time | `dd-mm-yyyy HH:mm` | `04-12-2026 14:30` |

Never render ISO or US ordering in any customer- or admin-facing surface.

## Identifiers

| Thing | Pattern | Example |
|---|---|---|
| Order number | `FX` plus sequential | `FX10248` |
| Product SKU | `FLO-<TYPE>-<NNN>` | `FLO-ROSE-010` |
| Slugs | kebab-case, unique | `red-rose-bouquet` |

## Code conventions

- PSR-12, enforced by Pint.
- Modules: `app/Modules/<Module>/` with `Actions/`, `Repositories/`, `Models/`,
  `Http/Controllers/{Web,Api}/`, `Http/Requests/`, `Http/Resources/`, `Providers/`.
- One Action per use case, one public method (`handle()`).
- **Every file under 300 lines.**
- No queries outside Repositories.
- No business logic in controllers, models or Blade.

## Forms

- Required fields marked with a **red asterisk**.
- Per-field validation with field-specific messages.
- On failure, scroll to and highlight the **first** invalid field, message shown inline.

## Admin list screens

Highlighted header row, server-side pagination, sortable columns, and import **and**
export in **CSV, XLSX and XLS**.
