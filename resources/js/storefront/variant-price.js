/*
 | Product page: when a variant is chosen, show that variant's price in the
 | headline. Every price is rendered by the server into a <template>; this only
 | swaps markup, so no price or discount is worked out in the browser.
 */
export function registerVariantPrice() {
    const headline = document.querySelector('[data-variant-price]');
    const form = document.getElementById('add-to-cart');

    if (! headline || ! form) {
        return;
    }

    const show = (variantId) => {
        const template = document.querySelector(`template[data-price-for="${CSS.escape(variantId)}"]`);

        if (template) {
            headline.replaceChildren(template.content.cloneNode(true));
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
