# Google - Search and Analytics

Built 25-12-2026, not tested. Decisions: [D-24a, D-24b](../00-overview/decisions.md).

**Hard rule:** prices are hidden from guests and unapproved customers, so no price is printed in
structured data or in meta and social tags for anyone, and an analytics event carries a price only when
`PriceAccess::visible()` is true.

## What each page prints

| Part | Where |
|---|---|
| Canonical address, robots rule, social tags | `<x-storefront.seo>` in the layout (`Content\View\Components\SeoTags`) |
| Private pages (`noindex`, never in the sitemap) | `App\Support\Seo\PrivatePages::ROUTES` - the one list; add a new private page there |
| Structured data | `<x-storefront.json-ld :data>`; built by `Catalog\Support\ProductSchema`, `Content\Support\SiteSchema`, `JsonLd::breadcrumbs()` |
| `/sitemap.xml` | `BuildSitemapAction`: fixed pages, live categories, products, offers and published pages |
| `/robots.txt` | A route, so the Sitemap line has the site's own address |

- The canonical address drops the query string; page 2 and on of the shop and a category keep `?page=`.
- `JsonLd::encode()` escapes `<`, `>`, `&` and quotes. Always print JSON in a page through it.
- **robots.txt on the server:** `public/.htaccess` sends it to the route (Apache, LiteSpeed). nginx would
  serve the file `public/robots.txt`, which has no Sitemap line: there, delete that file.

## Google Analytics 4

Off until **Settings > Google Analytics** has a measurement ID (`G-...`). Then a bar asks the visitor, and
nothing is loaded from Google before they accept. A link at the bottom of the page changes the answer.
`public/js/analytics.js` is a plain file, not in the Vite bundle.

| Event | When |
|---|---|
| `view_item` | Product page; price only for an approved customer |
| `add_to_cart` | After a product is added on the website |
| `begin_checkout` | Checkout opens; once per tab for the same lines |
| `apply_coupon` | A coupon is accepted; the code is also on `begin_checkout` and `purchase` |
| `purchase` | Order page of a **paid** order, never a test payment; once per browser |

- **No personal data:** no user id, name, phone, email or address. Query strings are cut from addresses
  (search words, PIN codes) except advertising tags; the order page is reported as `/order/success`.
- Never runs on account, sign-in, sign-up and report pages. A payment finished in the app is not counted.
- New event: build an `App\Support\Analytics\AnalyticsEvent`; pass it to the layout's `:events`, or
  `flash()` it before a redirect.
- The Content-Security-Policy allows `*.googletagmanager.com`, `*.google-analytics.com` and
  `*.analytics.google.com`.

## What the owner does

1. GA4: create a property and a web data stream; copy the measurement ID into Settings > Google Analytics.
2. In that stream's Enhanced measurement, switch off site search and form interactions.
3. In GA4, Admin > Data display > Key events: mark `purchase`.
4. Search Console: add the domain, prove it with the DNS record, submit `https://<domain>/sitemap.xml`.
5. Settings > Search engines: upload a sharing picture (1200 × 630 px).
