/*
 | The project form standard: on a failed submit, scroll to the first invalid
 | field, highlight it and leave its message inline beside it.
 |
 | Validation itself is server-side - a Form Request decides what is invalid,
 | never this file. After the redirect back, the Blade form components render
 | `data-invalid` on each failed field; this module only moves the viewport and
 | the focus to the first of them.
 |
 | It runs on load (classic form post) and on the `florex-form-invalid` event
 | (a Livewire component that validated without a page change).
 */
const HIGHLIGHT_CLASS = 'field-invalid';
const SCROLL_OFFSET_PX = 120;

function focusFirstInvalid(scope = document) {
    const field = scope.querySelector('[data-invalid="true"]');

    if (! field) {
        return;
    }

    const top = field.getBoundingClientRect().top + window.scrollY - SCROLL_OFFSET_PX;

    window.scrollTo({ top: Math.max(top, 0), behavior: 'smooth' });

    field.classList.add(HIGHLIGHT_CLASS);

    // Focus without a second scroll, since the smooth scroll above owns that.
    const control = field.matches('input, select, textarea')
        ? field
        : field.querySelector('input, select, textarea');

    control?.focus({ preventScroll: true });
}

function clearHighlightOnEdit() {
    document.addEventListener('input', (event) => {
        const field = event.target.closest('[data-invalid="true"]');

        if (! field) {
            return;
        }

        field.classList.remove(HIGHLIGHT_CLASS);
        field.dataset.invalid = 'false';
    });
}

export function registerFormErrors() {
    focusFirstInvalid();
    clearHighlightOnEdit();

    window.addEventListener('florex-form-invalid', () => focusFirstInvalid());
}
