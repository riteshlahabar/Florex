/*
 | Product image gallery: thumbnail selection swaps the main image. The images
 | are server-rendered from product_images, so this module never knows a URL -
 | it reads whatever the thumbnail points at.
 */
const ACTIVE_CLASS = 'active';

function initGallery(gallery) {
    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = [...gallery.querySelectorAll('.gallery-thumb')];

    if (! main || thumbs.length === 0) {
        return;
    }

    thumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            const source = thumb.dataset.src;

            if (! source) {
                return;
            }

            // The phone-only main image would otherwise keep overriding the
            // chosen thumbnail on small screens.
            gallery.querySelector('[data-gallery-mobile]')?.remove();

            main.src = source;
            main.alt = thumb.dataset.alt ?? main.alt;

            thumbs.forEach((other) => {
                other.classList.toggle(ACTIVE_CLASS, other === thumb);
                other.setAttribute('aria-pressed', other === thumb ? 'true' : 'false');
            });
        });
    });
}

export function registerGalleries() {
    document.querySelectorAll('[data-florex-gallery]').forEach(initGallery);
}
