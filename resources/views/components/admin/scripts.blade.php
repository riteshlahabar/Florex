{{--
    On a failed submit: scroll to the first invalid field, highlight it, and
    leave its message inline. The project form standard.

    This is a deliberate transcription of `resources/js/storefront/form-errors.js`
    rather than an import of it. The panel has **no JS bundle**: Cuba's assets
    need a second Vite entry that the storefront session owns, and until that
    lands the admin renders with no build step at all - which is worth keeping,
    because it means the panel cannot be broken by a missing manifest.

    Both copies read the same `data-invalid="true"` hook that
    `<x-admin.field>` and `<x-form.field>` write, so when the admin bundle
    exists this file becomes one `import` and the behaviour does not change.
    Validation itself is server-side in every case - a Form Request decides what
    is invalid, never this script.
--}}
<script>
    (function () {
        const HIGHLIGHT_CLASS = 'field-invalid';
        const SCROLL_OFFSET_PX = 90;

        function focusFirstInvalid() {
            const field = document.querySelector('[data-invalid="true"]');

            if (!field) {
                return;
            }

            const top = field.getBoundingClientRect().top + window.scrollY - SCROLL_OFFSET_PX;

            window.scrollTo({ top: Math.max(top, 0), behavior: 'smooth' });
            field.classList.add(HIGHLIGHT_CLASS);

            // Focused without a second scroll: the smooth scroll above owns that.
            const control = field.querySelector('input, select, textarea');
            control?.focus({ preventScroll: true });
        }

        document.addEventListener('input', function (event) {
            const field = event.target.closest('[data-invalid="true"]');

            if (!field) {
                return;
            }

            field.classList.remove(HIGHLIGHT_CLASS);
            field.dataset.invalid = 'false';
        });

        focusFirstInvalid();
    })();
</script>
<script>
    // Image upload controls: preview a chosen file before the form is saved.
    document.addEventListener('change', function (event) {
        const input = event.target;
        const box = input.closest && input.closest('[data-image-upload]');
        if (!box || input.type !== 'file' || !input.files || !input.files[0]) {
            return;
        }
        const preview = box.querySelector('[data-preview]');
        if (preview) {
            preview.src = URL.createObjectURL(input.files[0]);
            preview.classList.remove('d-none');
        }
    });
</script>
