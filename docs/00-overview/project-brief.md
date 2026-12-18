# Project Brief

## What FLOREX is

A **single-vendor, B2C** flower e-commerce platform serving **Nashik, Maharashtra**.
Brand: *FLOREX - Flower Exchange*. Tagline: *"Every Flower. Every Market. One Platform."*

Customers browse flowers, bouquets and garlands, then **schedule** delivery for a future
date and time slot. The model is deliberately not instant-commerce: FLOREX takes advance
bookings and confirms stock before accepting an order.

Despite the "Exchange" name, this is **not a marketplace** - one seller, no vendor
accounts, no payouts. Confirmed with the client.

## Who it serves

Retail consumers buying flowers for occasions - gifting, celebrations, ceremonies.
**No B2B**: no wholesale tiers, no bulk pricing, no minimum order quantities.

## Clients

| Client | Stack | Design source | Status |
|---|---|---|---|
| Storefront | Blade + Livewire | `FLOREX.zip` prototype | design ready |
| Mobile app | Flutter | pending from client | backend API built first |
| Admin | Blade + Bootstrap 5 | Cuba template | design ready |

All three sit on one Laravel 13 modular monolith with a shared domain layer, so the web
and the app can never disagree about pricing, serviceability or availability.

## Catalogue shape

- **Categories** - Roses, Bouquets, Garlands, Lilies, Marigold, Loose Flowers,
  Exotic & Seasonal
- **Colours** - Red, Pink, White, Yellow, Mixed
- **Products** - name, SKU (`FLO-ROSE-010`), image gallery, "product contains" list,
  description, care instructions, ratings
- **Variants carry the price** - e.g. Classic `INR 795` / With Chocolates `INR 1,095` /
  With Cake `INR 1,145`
- Coupons (`FLOREX10`), verified reviews, related products
- Orders numbered `FX10248`

## Pricing visibility

Prices are **public**. The original prototype gated prices behind a customer-approval
workflow; the December 2026 update removed it. Remnants in the prototype
(`approval-status.html`, *"Approved only"* sort labels) are dead and are not carried over.

## Scope boundaries

In scope: catalogue, cart, scheduled delivery, Razorpay and cash on delivery checkout, order
confirmation workflow, customer accounts, reviews, coupons, fully admin-managed content,
notifications, and the `/api/v1` surface for the Flutter app.

Out of scope: same-day/instant delivery, multi-vendor, B2B pricing, WhatsApp
notifications (kept pluggable), multi-language, multi-city beyond Nashik PIN codes.
