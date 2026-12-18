/*
 | FLOREX storefront script entry.
 |
 | Everything here is progressive enhancement over server-rendered markup:
 | sliders, galleries, accordions, the filter drawer, toasts and the form-error
 | scroll. No catalogue data, no prices and no business rules live in this
 | bundle - the prototype's js/main.js and js/shop.js held a hardcoded product
 | array, client-side price maps and client-side filtering, none of which were
 | carried over. Anything that needs server state is a Livewire component
 | instead. See docs/04-storefront/components.md.
 */
import { registerToast } from './storefront/toast.js';
import { registerHeroSliders } from './storefront/hero-slider.js';
import { registerGalleries } from './storefront/gallery.js';
import { registerAccordions } from './storefront/accordion.js';
import { registerFilterDrawer } from './storefront/filter-drawer.js';
import { registerFormErrors } from './storefront/form-errors.js';
import { registerCartBadge } from './storefront/cart-badge.js';
import { registerAccountMenu } from './storefront/account-menu.js';
import { registerPincodePlace } from './storefront/pincode-place.js';
import { registerCheckoutTotal } from './storefront/checkout-total.js';
import { registerVariantPrice } from './storefront/variant-price.js';
import { registerVariantGallery } from './storefront/variant-gallery.js';

function boot() {
    registerToast();
    registerHeroSliders();
    registerGalleries();
    registerAccordions();
    registerFilterDrawer();
    registerFormErrors();
    registerCartBadge();
    registerAccountMenu();
    registerPincodePlace();
    registerCheckoutTotal();
    registerVariantPrice();
    registerVariantGallery();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
