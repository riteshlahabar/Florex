/*
 | Transient status message. The prototype defined this three times over
 | (main.js `notify`, shop.js `toast`, pages.js `florexToast`); it is one
 | behaviour, so it is one module.
 |
 | Exposed on `window.florexToast` as well as exported, so a Livewire
 | component can surface a server-side message with
 | `$this->dispatch('florex-toast', message: '...')`.
 */
const VISIBLE_CLASS = 'show';
const DISMISS_AFTER_MS = 2600;

let dismissTimer;

export function showToast(message) {
    const el = document.getElementById('toast');

    if (! el || ! message) {
        return;
    }

    el.textContent = message;
    el.classList.add(VISIBLE_CLASS);

    clearTimeout(dismissTimer);
    dismissTimer = setTimeout(() => el.classList.remove(VISIBLE_CLASS), DISMISS_AFTER_MS);
}

export function registerToast() {
    window.florexToast = showToast;

    window.addEventListener('florex-toast', (event) => showToast(event.detail?.message));
}
