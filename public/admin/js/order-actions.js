/*
 * Order action popups (resources/views/components/admin/modal-form.blade.php).
 *
 * One popup per action per page. The button that opens it carries the order:
 * data-order-key (the route key), data-order-number, and any extra values the
 * popup shows or pre-fills (data-to, data-amount, data-reason, data-title ...),
 * matched to [data-fill="<camelCaseName>"] inside the popup.
 *
 * Bootstrap owns the focus trap and Escape; this script focuses the first field
 * on open, returns focus to the menu that opened it, and reopens a popup whose
 * submit failed validation.
 */
(function () {
    function fill(modal, trigger) {
        const form = modal.querySelector('form');
        const key = trigger.dataset.orderKey || '';

        form.reset();
        form.action = form.dataset.actionTemplate.replace('__ORDER__', encodeURIComponent(key));
        form.querySelector('[name="_order"]').value = key;
        form.querySelector('[name="_number"]').value = trigger.dataset.orderNumber || '';

        modal.querySelectorAll('[data-fill]').forEach(function (el) {
            const value = trigger.dataset[el.dataset.fill];

            if (value === undefined) {
                return;
            }

            if (el.matches('input, textarea, select')) {
                el.value = value;
            } else {
                el.textContent = value;
            }
        });

        // A time field starts at now, in India, whatever this computer's zone.
        modal.querySelectorAll('[data-fill-now]').forEach(function (el) {
            const part = {};
            new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Kolkata', day: '2-digit', month: '2-digit', year: 'numeric',
                hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
            }).formatToParts(new Date()).forEach(function (p) { part[p.type] = p.value; });
            el.value = part.day + '-' + part.month + '-' + part.year + ' ' + part.hour + ':' + part.minute;
        });

        // Errors belong to the submit that failed, not to the next order opened.
        modal.querySelectorAll('[data-invalid="true"]').forEach(function (field) {
            field.dataset.invalid = 'false';
            field.classList.remove('field-invalid');
            field.querySelector('.invalid-feedback')?.remove();
        });
        modal.querySelectorAll('.modal-body > .alert').forEach(function (alert) {
            alert.remove();
        });

        const menu = trigger.closest('.dropdown');
        modal.returnFocusTo = menu ? menu.querySelector('[data-bs-toggle="dropdown"]') : trigger;
    }

    document.addEventListener('show.bs.modal', function (event) {
        const modal = event.target;

        if (modal.matches('[data-order-modal]') && event.relatedTarget) {
            fill(modal, event.relatedTarget);
        }
    });

    document.addEventListener('shown.bs.modal', function (event) {
        const modal = event.target;

        if (!modal.matches('[data-order-modal]')) {
            return;
        }

        // Two lookups: one selector list would answer with the first field on the page, wrong or not.
        const field = modal.querySelector('[data-invalid="true"] textarea, [data-invalid="true"] input, [data-invalid="true"] select')
            || modal.querySelector('.modal-body textarea, .modal-body input:not([type="hidden"]), .modal-body select');
        (field || modal.querySelector('[type="submit"]')).focus();
    });

    document.addEventListener('hidden.bs.modal', function (event) {
        const target = event.target.returnFocusTo;

        if (target && document.body.contains(target)) {
            target.focus();
        }
    });

    // A double click must not post the same decision twice.
    document.addEventListener('submit', function (event) {
        if (event.target.closest('[data-order-modal]')) {
            event.target.querySelector('[type="submit"]').disabled = true;
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-order-modal][data-reopen="true"]').forEach(function (modal) {
            const number = modal.querySelector('[name="_number"]').value;
            const opener = number ? document.querySelector('[data-order-number="' + CSS.escape(number) + '"]:not(.modal *)') : null;
            const menu = opener ? opener.closest('.dropdown') : null;
            modal.returnFocusTo = menu ? menu.querySelector('[data-bs-toggle="dropdown"]') : opener;

            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    });
})();
