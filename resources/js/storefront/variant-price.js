/*
 | Product page: when a variant is chosen, show that variant's price and SKU.
 | Every price and SKU is rendered by the server into a <template>; this only
 | swaps markup, so no price or discount is worked out in the browser. The PIN
 | check form carries the ticked option, so its reload opens on the same one.
 */
export function registerVariantPrice() {
    const headline = document.querySelector('[data-variant-price]');
    const form = document.getElementById('add-to-cart');

    if (! headline || ! form) {
        return;
    }

    const sku = document.querySelector('[data-variant-sku]');
    const keep = document.querySelector('[data-variant-keep]');

    const swap = (target, selector) => {
        const template = document.querySelector(selector);

        if (target && template) {
            target.replaceChildren(template.content.cloneNode(true));
        }
    };

    const show = (variantId) => {
        const id = CSS.escape(variantId);

        swap(headline, `template[data-price-for="${id}"]`);
        swap(sku, `template[data-sku-for="${id}"]`);

        if (keep) {
            keep.value = variantId;
        }
    };

    form.addEventListener('change', (event) => {
        if (event.target.name === 'variant_id') {
            show(event.target.value);
        }
    });

    // A page restored with a different option ticked (back button, old input).
    const checked = form.querySelector('input[name="variant_id"]:checked');

    if (checked) {
        show(checked.value);
    }
}
