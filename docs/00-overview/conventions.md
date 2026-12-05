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
- Delivery dates are calendar dates in IST - a date must never shift by a timezone bug.

### What is actually stored: IST, not UTC

Earlier revisions of `CLAUDE.md` and of this file said "store UTC, display IST". **That is not
what the application does**, and writing code against it produces datetimes that are
silently wrong by 5h30m.

Because `app.timezone` is `Asia/Kolkata`, Eloquent formats a datetime in IST on the way
in and parses it as IST on the way out. The MySQL connection timezone is `+05:30` to
match. Measured round trip:

| Step | Value |
|---|---|
| Intended IST wall clock | `2026-12-05 18:00:00` |
| Raw database column | `2026-12-05 18:00:00` |
| Read back, formatted | `05-12-2026 18:00` |
| Read back, ISO | `2026-12-05T18:00:00+05:30` |

So the system is **self-consistent**, and the API's ISO fields carry `+05:30` — a client
gets an unambiguous instant and needs no local knowledge. Nothing shipped is wrong.

**The rule that follows: never convert a datetime before storing it.** `now()` and a
Carbon instance in IST are already correct. Calling `->utc()` first writes the UTC wall
clock into a column that will be read back as IST — 18:00 becomes 12:30, with no error
anywhere. That shipped once, in the phase 5 day-before delivery reminder: every customer
would have been reminded at lunchtime the day before.

Whether storage *should* move to UTC is an open decision for the project owner, recorded
in [`STATUS.md`](../STATUS.md). It would be a migration across every datetime column in
the schema, so it is not a change to make in passing.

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
