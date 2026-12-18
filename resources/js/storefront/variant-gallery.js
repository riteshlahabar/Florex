/*
 | Product page: when a variant is chosen, the gallery shows that variant's
 | photos, or the product's when it has none. Every gallery is rendered by the
 | server into a <template data-gallery-for> (components/product/gallery);
 | this only swaps markup and never builds an image URL.
 */
export function registerVariantGallery() {
    const gallery = document.querySelector('[data-florex-gallery][data-gallery-showing]');
    const form = document.getElementById('add-to-cart');

    if (! gallery || ! form || ! document.querySelector('template[data-gallery-for]')) {
        return;
    }

    const show = (variantId) => {
        const own = document.querySelector(`template[data-gallery-for="${CSS.escape(variantId)}"]`);
        const key = own ? variantId : 'product';
        const template = own ?? document.querySelector('template[data-gallery-for="product"]');

        if (! template || gallery.dataset.galleryShowing === key) {
            return;
        }

        gallery.replaceChildren(template.content.cloneNode(true));
        gallery.dataset.galleryShowing = key;
    };

    form.addEventListener('change', (event) => {
        if (event.target.name === 'variant_id') {
            show(event.target.value);
        }
    });

    // A page restored with a different option ticked (back button).
    const checked = form.querySelector('input[name="variant_id"]:checked');

    if (checked) {
        show(checked.value);
    }
}
