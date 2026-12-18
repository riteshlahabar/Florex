/*
 | Fills a blank District and State on an address form from its PIN code, using
 | the same public lookup the app uses. The fields stay editable: only a blank
 | field, or one this module filled itself, is ever written to.
 */
const PLACE_FIELDS = ['district', 'state'];

async function fillPlace(form, pincode) {
    const response = await fetch(`/api/v1/delivery/check/${pincode}`, { headers: { Accept: 'application/json' } });

    // A typed district still works, so a failed lookup is not an error here.
    if (! response.ok) {
        return;
    }

    const { data } = await response.json();

    // The customer may have typed on while the lookup ran.
    if (form.elements.pincode.value.trim() !== pincode) {
        return;
    }

    PLACE_FIELDS.forEach((name) => {
        const input = form.elements[name];
        const isOurs = input.value.trim() === '' || input.value === input.dataset.filled;

        if (isOurs && data[name]) {
            input.value = data[name];
            input.dataset.filled = data[name];
            // Clears a "please enter" highlight, as typing would.
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
}

export function registerPincodePlace() {
    document.querySelectorAll('form[data-pincode-form]').forEach((form) => {
        const lookUp = () => {
            const pincode = form.elements.pincode.value.trim();

            if (/^[1-9]\d{5}$/.test(pincode)) {
                fillPlace(form, pincode).catch(() => {});
            }
        };

        form.elements.pincode.addEventListener('input', lookUp);

        // An address saved before the district existed opens with it blank.
        if (PLACE_FIELDS.some((name) => form.elements[name].value.trim() === '')) {
            lookUp();
        }
    });
}
