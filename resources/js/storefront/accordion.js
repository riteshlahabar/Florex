/*
 | FAQ and policy accordions. The prototype used inline `onclick` attributes;
 | this is delegated instead, so admin-managed FAQ rows need no handler
 | wiring and nothing inline has to be allowed by a content security policy.
 */
const OPEN_CLASS = 'open';

export function registerAccordions() {
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('.faq-question');

        if (! trigger) {
            return;
        }

        const item = trigger.closest('.faq-item');

        if (! item) {
            return;
        }

        const willOpen = ! item.classList.contains(OPEN_CLASS);

        item.classList.toggle(OPEN_CLASS, willOpen);
        trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
}
