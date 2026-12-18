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
            // A popup's fields are its own: order-actions.js reopens the popup and focuses them.
            const field = Array.from(document.querySelectorAll('[data-invalid="true"]'))
                .find((candidate) => !candidate.closest('.modal'));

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
{{-- Image inputs: preview, and reduce a large photo to under 2 MB before it is sent. --}}
<script src="{{ asset('admin/js/image-upload.js') }}?v={{ filemtime(public_path('admin/js/image-upload.js')) }}" data-image-upload-script
        data-max-bytes="{{ \App\Support\Images\UploadLimits::imageBytes() }}"
        data-form-bytes="{{ \App\Support\Images\UploadLimits::formBytes() }}"
        data-max-files="{{ \App\Support\Images\UploadLimits::files() }}"></script>
{{-- New photos chosen in a multi-photo input: remove, and move earlier / later, before saving. --}}
<script src="{{ asset('admin/js/new-photos.js') }}?v={{ filemtime(public_path('admin/js/new-photos.js')) }}" defer></script>
{{-- Order action popups: fill, focus, and reopen after a failed submit. --}}
<script src="{{ asset('admin/js/order-actions.js') }}?v={{ filemtime(public_path('admin/js/order-actions.js')) }}" defer></script>
