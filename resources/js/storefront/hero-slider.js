/*
 | Hero slider. Purely visual: the slides themselves are rendered server-side
 | from the banners the admin chose for the `hero_slider` home section, so this
 | module only moves between whatever markup it is given.
 |
 | The autoplay interval is a per-section setting, read from
 | `data-autoplay-ms` on the slider root. Zero or absent disables autoplay.
 */
const ACTIVE_CLASS = 'active';

function activate(slider, index) {
    const slides = [...slider.querySelectorAll('.hero-slide')];
    const dots = [...slider.querySelectorAll('.hero-dots button')];

    if (slides.length === 0) {
        return;
    }

    const next = (index + slides.length) % slides.length;

    slides.forEach((slide, i) => {
        slide.classList.toggle(ACTIVE_CLASS, i === next);
        slide.setAttribute('aria-hidden', i === next ? 'false' : 'true');
    });

    dots.forEach((dot, i) => {
        dot.classList.toggle(ACTIVE_CLASS, i === next);
        dot.setAttribute('aria-current', i === next ? 'true' : 'false');
    });

    slider.dataset.currentSlide = String(next);
}

function current(slider) {
    return Number(slider.dataset.currentSlide ?? 0);
}

function initSlider(slider) {
    activate(slider, current(slider));

    slider.querySelectorAll('.hero-dots button').forEach((dot, index) => {
        dot.addEventListener('click', () => activate(slider, index));
    });

    slider.querySelectorAll('[data-slide-step]').forEach((arrow) => {
        arrow.addEventListener('click', () => {
            activate(slider, current(slider) + Number(arrow.dataset.slideStep));
        });
    });

    const autoplayMs = Number(slider.dataset.autoplayMs ?? 0);

    if (autoplayMs <= 0) {
        return;
    }

    let timer = setInterval(() => activate(slider, current(slider) + 1), autoplayMs);

    // Pausing on hover keeps a slide readable for anyone who stopped to read it.
    slider.addEventListener('mouseenter', () => clearInterval(timer));
    slider.addEventListener('mouseleave', () => {
        timer = setInterval(() => activate(slider, current(slider) + 1), autoplayMs);
    });
}

export function registerHeroSliders() {
    document.querySelectorAll('[data-florex-slider]').forEach(initSlider);
}
