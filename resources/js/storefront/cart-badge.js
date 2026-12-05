/*
 | Keeps the header cart badge in step with Livewire cart changes.
 |
 | The badge is server-rendered by CartCountComposer on every page load; a
 | Livewire component that changes the cart dispatches `cart-updated` with the
 | new count, and this writes it into the badge without a reload.
 */
export function registerCartBadge() {
    window.addEventListener('cart-updated', (event) => {
        const count = event.detail?.count;

        if (typeof count !== 'number') {
            return;
        }

        document.querySelectorAll('.head-action .count').forEach((badge) => {
            badge.textContent = String(count);
        });
    });
}
