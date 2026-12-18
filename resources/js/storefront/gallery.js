/*
 | Product image gallery: thumbnail selection swaps the main image. The images
 | are server-rendered; this module never knows a URL - it reads whatever the
 | thumbnail points at. One listener per gallery, so thumbnails swapped in by
 | variant-gallery.js work without being set up again.
 */
const ACTIVE_CLASS = 'active';

function initGallery(gallery) {
    gallery.addEventListener('click', (event) => {
        const thumb = event.target.closest('.gallery-thumb');
        const main = gallery.querySelector('[data-gallery-main]');
        const source = thumb?.dataset.src;

        if (! thumb || ! main || ! source) {
            return;
        }

        // The phone-only main image would otherwise keep overriding the
        // chosen thumbnail on small screens.
        gallery.querySelector('[data-gallery-mobile]')?.remove();

        main.src = source;
        main.alt = thumb.dataset.alt ?? main.alt;

        // Only the thumbnails in the same row: phones and desktops have their own.
        thumb.parentElement.querySelectorAll('.gallery-thumb').forEach((other) => {
            other.classList.toggle(ACTIVE_CLASS, other === thumb);
            other.setAttribute('aria-pressed', other === thumb ? 'true' : 'false');
        });
    });
}

export function registerGalleries() {
    document.querySelectorAll('[data-florex-gallery]').forEach(initGallery);
}
