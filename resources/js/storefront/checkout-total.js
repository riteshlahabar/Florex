/*
 | The delivery charge belongs to the address's PIN, so the summary follows the
 | chosen address. Every amount is worked out by the server and printed on the
 | address option; this module only shows the right one, and sends it back as
 | the total the customer agreed to. The server prices the order again.
 */
export function registerCheckoutTotal() {
    const form = document.getElementById('place-order');

    if (! form) {
        return;
    }

    const show = (option) => {
        document.querySelectorAll('[data-checkout-delivery]').forEach((el) => { el.textContent = option.dataset.delivery; });
        document.querySelectorAll('[data-checkout-total]').forEach((el) => { el.textContent = option.dataset.total; });
        form.elements.expected_total_paise.value = option.dataset.totalPaise;
    };

    document.addEventListener('change', (event) => {
        if (event.target.matches('input[name="address_id"][form="place-order"]')) {
            show(event.target);
        }
    });

    // Enter in the coupon box means Apply.
    document.getElementById('coupon_code')?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            document.querySelector('[data-apply-coupon]').click();
        }
    });

    // A browser restoring the page may bring back a different choice.
    const sync = () => {
        const chosen = document.querySelector('input[name="address_id"][form="place-order"]:checked');

        if (chosen) {
            show(chosen);
        }
    };

    sync();
    window.addEventListener('pageshow', sync);
}
