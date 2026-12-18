/**
 * The product form's variants: add and remove rows, show the discount, and
 * catch mistakes before the form is sent.
 *
 * A browser forgets chosen photos when a form comes back with errors, so the
 * checks here save choosing them again. The server makes the same checks, and
 * more (ProductRequest); without this script the form still works with the
 * rows already on the page.
 */
(function () {
    'use strict';

    const form = document.querySelector('[data-product-form]');
    const rows = form.querySelector('[data-variant-rows]');
    const template = form.querySelector('[data-variant-template]');
    const addButton = form.querySelector('[data-add-variant]');
    const RUPEES = /^\d+(\.\d{1,2})?$/;
    const SKU = /^[A-Z0-9]+(-[A-Z0-9]+)*$/;

    function allRows() {
        return Array.from(rows.querySelectorAll('[data-variant-row]'));
    }

    function orderOf(row) {
        return row.querySelector('[name$="[sort_order]"]');
    }

    /* Rows */

    function renumber() {
        const all = allRows();
        all.forEach(function (row, index) {
            row.querySelector('[data-variant-number]').textContent = index + 1;
            row.setAttribute('aria-label', 'Variant ' + (index + 1));
            const remove = row.querySelector('[data-remove-variant]');
            if (remove) {
                // A product needs one variant, so the last row stays.
                remove.hidden = all.length === 1;
            }
        });
        addButton.textContent = all.length === 0 ? 'Add a variant' : 'Add another variant';
    }

    function chooseDefault() {
        const first = rows.querySelector('[name="default_variant"]');
        if (first && !rows.querySelector('[name="default_variant"]:checked')) {
            first.checked = true;
        }
    }

    function addRow() {
        const key = Number(rows.dataset.nextKey);
        rows.dataset.nextKey = key + 1;

        const last = Math.max(-1, ...allRows().map((each) => Number(orderOf(each).value) || 0));
        const holder = document.createElement('template');
        holder.innerHTML = template.innerHTML.replaceAll('__KEY__', String(key));
        const row = holder.content.querySelector('[data-variant-row]');
        rows.append(row);
        orderOf(row).value = last + 1;

        prepare(row);
        renumber();
        chooseDefault();
        row.scrollIntoView({ block: 'center', behavior: 'smooth' });
        row.querySelector('input:not([type="hidden"])').focus({ preventScroll: true });
    }

    function prepare(row) {
        row.querySelector('[data-discount-box]').hidden = false;
        showDiscount(row);
    }

    /* Discount, in paise: no floats for money */

    function paise(text) {
        if (!RUPEES.test(text.trim())) {
            return null;
        }
        const parts = text.trim().split('.');

        return Number(parts[0]) * 100 + Number((parts[1] || '').padEnd(2, '0'));
    }

    function rupees(value) {
        return Math.floor(value / 100) + '.' + String(value % 100).padStart(2, '0');
    }

    function showDiscount(row) {
        const mrp = paise(row.querySelector('[data-mrp]').value);
        const selling = paise(row.querySelector('[data-selling]').value);
        const out = row.querySelector('[data-discount]');

        if (mrp === null || selling === null) {
            out.textContent = '';

            return;
        }
        const off = mrp - selling;
        let text = off > 0 ? 'Discount: ₹' + rupees(off) + ' (' + Math.floor(off * 100 / mrp) + '%).' : 'Discount: none.';
        // A percentage with two decimals, so it reads like paise: 12.5 is 1250.
        const tax = paise(form.querySelector('[name="tax_rate"]').value);
        if (tax) {
            text += ' With ' + tax / 100 + '% tax the customer pays ₹' + rupees(selling + Math.floor((selling * tax + 5000) / 10000)) + '.';
        }
        out.textContent = text;
    }

    function fillSelling(row) {
        const mrp = paise(row.querySelector('[data-mrp]').value);
        const value = paise(row.querySelector('[data-discount-value]').value);
        if (mrp === null || value === null) {
            return;
        }
        const percent = row.querySelector('[data-discount-type]').value === 'percent';
        const off = percent ? Math.round(mrp * value / 10000) : value;
        const selling = row.querySelector('[data-selling]');
        selling.value = rupees(Math.max(0, mrp - off));
        selling.dispatchEvent(new Event('input', { bubbles: true }));
    }

    /* Checks before sending */

    function clearError(field) {
        field.querySelectorAll('.invalid-feedback').forEach((node) => node.remove());
        field.querySelectorAll('[aria-invalid="true"]').forEach((control) => control.setAttribute('aria-invalid', 'false'));
        field.classList.remove('field-invalid');
        field.dataset.invalid = 'false';
    }

    function showError(control, text) {
        const field = control.closest('[data-invalid]');
        clearError(field);
        const note = document.createElement('div');
        note.className = 'invalid-feedback d-block';
        note.id = control.id + '-error';
        note.setAttribute('role', 'alert');
        note.textContent = text;
        field.append(note);
        field.dataset.invalid = 'true';
        field.classList.add('field-invalid');
        control.setAttribute('aria-invalid', 'true');

        return field;
    }

    function labelOf(control) {
        const label = form.querySelector('label[for="' + control.id + '"]');

        return label ? label.textContent.replace('*', '').trim() : 'This field';
    }

    function problem(control, skus) {
        const value = control.value.trim();

        if (value === '') {
            if (!control.required) {
                return null;
            }

            return control.type === 'file' ? 'Please choose a photo.' : labelOf(control) + ' is required.';
        }
        if (control.matches('[data-sku], #sku') && !SKU.test(value)) {
            return 'A SKU is uppercase letters, numbers and hyphens, e.g. FLO-ROSE-010.';
        }
        if (control.matches('[data-sku]')) {
            if (skus.has(value)) {
                return 'Another variant in this form has the same SKU.';
            }
            skus.add(value);
        }
        if (control.matches('[data-mrp], [data-selling]') && !RUPEES.test(value)) {
            return 'Enter an amount in rupees, e.g. 795 or 795.50.';
        }
        if (control.matches('[data-mrp]')) {
            const selling = paise(control.closest('[data-variant-row]').querySelector('[data-selling]').value);
            if (selling !== null && paise(value) < selling) {
                return 'The MRP cannot be lower than the price - that would show as a negative discount.';
            }
        }
        if (control.matches('[data-whole]') && !/^\d+$/.test(value)) {
            return 'Enter a whole number, 0 or more.';
        }

        return null;
    }

    form.addEventListener('submit', function (event) {
        const skus = new Set();
        let first = null;

        Array.from(form.elements).forEach(function (control) {
            if (control.disabled || control.type === 'hidden' || !control.id || !control.closest('[data-invalid]')) {
                return;
            }
            const text = problem(control, skus);
            if (text) {
                const field = showError(control, text);
                first ??= { field: field, control: control };
            }
        });

        if (first) {
            event.preventDefault();
            first.field.scrollIntoView({ block: 'center', behavior: 'smooth' });
            first.control.focus({ preventScroll: true });
        }
    });

    form.addEventListener('input', function (event) {
        const field = event.target.closest('[data-invalid]');
        // A file input's message belongs to image-upload.js.
        if (field && event.target.type !== 'file' && field.querySelector('.invalid-feedback')) {
            clearError(field);
        }
        if (event.target.name === 'tax_rate') {
            allRows().forEach(showDiscount);
        }
        const row = event.target.closest('[data-variant-row]');
        if (row) {
            showDiscount(row);
        }
    });

    form.addEventListener('change', function (event) {
        if (event.target.type !== 'file' || event.target.files.length === 0) {
            return;
        }
        const field = event.target.closest('[data-invalid]');
        field.querySelector('[data-photo-again]')?.remove();
        field.querySelectorAll(':scope > .invalid-feedback').forEach((node) => node.remove());
        field.dataset.invalid = 'false';
        field.classList.remove('field-invalid');
    });

    form.addEventListener('click', function (event) {
        const row = event.target.closest('[data-variant-row]');
        if (event.target.closest('[data-add-variant]')) {
            addRow();
        } else if (event.target.closest('[data-remove-variant]')) {
            row.remove();
            renumber();
            chooseDefault();
            addButton.focus();
        } else if (event.target.closest('[data-discount-apply]')) {
            fillSelling(row);
        }
    });

    // Every problem is shown at its own field, not one browser bubble at a time.
    form.noValidate = true;
    addButton.hidden = false;
    allRows().forEach(prepare);
    renumber();
})();
