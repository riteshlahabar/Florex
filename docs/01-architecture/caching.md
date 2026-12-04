# Caching

A fully dynamic storefront means every label, menu item and banner is a database row.
Left uncached, one page render becomes hundreds of queries. Caching is **mandatory**, not
an optimisation.

---

## Rule: never cache an Eloquent model

**Cache primitive rows and rehydrate.** Use `App\Support\Cache\ModelCache` —
`rememberOne`, `rememberMany`, `rememberTree` — and never wrap a query that returns
models in `Cache::rememberForever()`.

Do not cache a model, a collection of models, or anything holding a `Money` or a
`Carbon`. Cache arrays and scalars.

### The trap this closes

Laravel 13 ships `config/cache.php` with `'serializable_classes' => false`, so every
store that serializes calls `unserialize($value, ['allowed_classes' => false])`. It
exists to stop a gadget chain if `APP_KEY` leaks. FLOREX originally cached Eloquent
collections, which under that flag cannot come back.

The symptom is request-ordered, which is what made it dangerous:

| Request | What happened |
|---|---|
| 1st (cold cache) | the repository runs the query and returns a real `Collection` — **200** |
| 2nd (warm cache) | the value reads back as `__PHP_Incomplete_Class`, the return type fails — **500** |

**Nine cached reads were affected**: colours, the category menu tree, home sections,
menus, pages, FAQs, **delivery slots and serviceable PIN codes**. The last two are the
serious ones — `SlotRepository::active()` feeds `AvailableSlotsAction` and
`AvailableDatesAction`, so the checkout date and slot pickers broke on the second
request, as did the API's `/delivery/dates` and `/delivery/slots`.

`ProductRepository` caches nothing; product listings were never at risk.

### Why the flag stays `false`

An explicit allow-list of the cached classes was tried and **reverted**. It hands back
part of the surface the flag exists to close, and it fails *silently in production* the
first time someone caches a class without listing it. Caching primitives needs no list
and cannot regress that way.

`config/cache.php` carries a comment saying so and pointing here, so nobody re-adds a
list in six months.

### How ModelCache works

It stores **raw, uncast database attributes** — `getAttributes()`, never `toArray()`,
which applies casts and would then hydrate wrong values back — and rehydrates with
`Model::hydrate()`. Relations do not survive hydration, so a nested read caches one flat
row set and `rememberTree` rebuilds the nesting after the read. That is what the category
menu tree and the menus use.

---

## Testing a cached read

There are two blind spots, and both matter:

1. `phpunit.xml` sets `CACHE_STORE=array`, and the array store is built with
   `serialize => false`. Under test, nothing is ever serialized — which is why the bug
   shipped green under 177 tests.
2. A cache store can **degrade an unserializable payload to a miss** rather than
   returning the broken value, in which case the repository simply recomputes and a
   read-twice test passes whether the bug is present or not. This was observed on the
   sqlite-backed database store.

Because of (2), **a read-twice test is only trustworthy once you have watched it fail.**
`DomainTestCase::withSerializingCache()` switches to the database store *and* forces
`cache.serializable_classes => false`, then drops the resolved cache manager so the new
configuration actually takes effect. Verified by reverting `ColourRepository` to caching
models and confirming the guard fails with the real
`__PHP_Incomplete_Class` error — twice, on separate occasions. If you add a cached read,
do the same: break it on purpose once and watch the test go red.

| Guard | What it holds |
|---|---|
| `tests/Feature/CachedReadsSurviveTheCacheTest` | all nine cached reads, read twice through a serializing store with production's flag, asserting casts survive too |
| `tests/Feature/Api/CacheSerializationTest` | the flag has not been widened, and no cached payload *would* need it widened — with a self-check that a raw Eloquent collection does fail the round trip |

The two hold opposite directions: one proves the reads work, the other proves nothing has
quietly started needing the flag relaxed.

---

## What is cached

| Data | Key | Invalidated by |
|---|---|---|
| Settings | `settings.all` | Saving any setting |
| Header/footer menus | `content.menu.{location}` | Saving a menu or menu item |
| Home sections | `content.home_sections.active` | Saving a home section |
| Category menu tree | `catalog.categories.menu` | Saving a category |
| Colours | `catalog.colours.active` | Saving a colour |
| FAQs | `content.faqs.grouped` | Saving a FAQ |
| CMS page by slug | `content.page.{slug}` | Saving that page |
| Serviceable PIN list | `pincodes.active` | Saving a PIN code |
| Delivery slot definitions | `slots.active` | Saving a slot |

Each key is invalidated by its owning repository's `forget()`. **No blanket
`cache:clear` on admin save** — it would flush unrelated keys and cause a thundering
herd.

## What is never cached, on purpose

- `PincodeRepository::findActive()` and `SlotRepository::findActive()` — rule 2 and rule
  4's authoritative checks, re-run inside the order transaction. They must see a PIN code
  or slot an admin deactivated a moment ago.
- `SlotBookingRepository` — capacity is always read live and under lock. A cached count
  would let two customers both see the last place as free.
- `BannerRepository` and `OfferRepository` — both resolve `starts_at`/`ends_at` against
  the clock, so something scheduled for noon appears at noon.
- Cart contents, order data, and anything user-specific.

Slot **definitions** are cached; slot **availability** is not.

---

## Store

`database` by default, already configured. Redis is a drop-in upgrade for production —
and note it serializes too, so the rule above applies there identically.

## Image delivery

Product and banner images are served in multiple sizes. The API returns a size map so the
Flutter client never downloads a full-resolution webp over mobile data.
