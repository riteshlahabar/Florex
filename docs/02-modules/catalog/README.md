# Catalog Module

Namespace `Florex\Catalog`.

Owns the product catalogue: taxonomy, products, priced variants, imagery and reviews.

## Responsibility

- Categories (nested, menu-visible, SEO) and colours
- Products with gallery, contains-list, description, care instructions
- **Variants, which carry the price** - Classic / With Chocolates / With Cake
- Related products, manual or rule-based
- Customer reviews with moderation

## Not its responsibility

- Serviceability or delivery dates (`Delivery` module)
- Cart pricing snapshots (`Cart` module)
- Coupons (`Offers` module)

## Key rules

- **Price lives on the variant**, never the product. Every money column is `*_paise`.
- Discount percent is **derived** from `mrp_paise` and `price_paise`, never stored.
- Prices are **public** - the old approval gate is gone.
- Reviews are `pending` until an admin approves them.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
