/*
 | Closes the header account dropdown on a click outside it or on Escape.
 |
 | The dropdown is a <details> element and opens and closes by itself; this
 | only adds the closing a customer expects from a menu.
 */
export function registerAccountMenu() {
    const menus = document.querySelectorAll('details.account-menu');

    if (menus.length === 0) {
        return;
    }

    document.addEventListener('click', (event) => {
        menus.forEach((menu) => {
            if (menu.open && !menu.contains(event.target)) {
                menu.open = false;
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        menus.forEach((menu) => {
            if (menu.open) {
                menu.open = false;
                menu.querySelector('summary')?.focus();
            }
        });
    });
}
