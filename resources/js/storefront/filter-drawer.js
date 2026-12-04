/*
 | Mobile shop-filter drawer. Only opens and closes the sidebar: the filtering
 | itself is server-side, so that the result set, its count and its pagination
 | can never disagree with each other the way the prototype's client-side
 | filter did.
 */
const OPEN_CLASS = 'open';

export function registerFilterDrawer() {
    const toggle = document.querySelector('[data-filter-toggle]');
    const sidebar = document.querySelector('[data-filter-sidebar]');

    if (! toggle || ! sidebar) {
        return;
    }

    toggle.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle(OPEN_CLASS);

        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
}
