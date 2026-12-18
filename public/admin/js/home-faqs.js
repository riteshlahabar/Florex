/**
 * The FAQ list on the homepage FAQ section form (admin/content/home/faqs-field):
 * add a question from the <template>, remove one, move one up or down. The
 * posted order is the order on the page, so moving is only moving the element.
 * The server validates every row (HomeSectionFaqRules).
 */
(function () {
    'use strict';

    let added = 0;

    document.addEventListener('click', function (event) {
        const box = event.target.closest('[data-home-faqs]');
        if (!box) {
            return;
        }
        const list = box.querySelector('[data-faq-rows]');

        if (event.target.closest('[data-faq-add]')) {
            added += 1;
            const html = box.querySelector('[data-faq-template]').innerHTML.replaceAll('__KEY__', 'n' + Date.now() + added);
            list.insertAdjacentHTML('beforeend', html);
            list.lastElementChild.querySelector('input:not([type="hidden"])')?.focus();

            return;
        }

        const row = event.target.closest('[data-faq-row]');
        if (!row) {
            return;
        }
        if (event.target.closest('[data-faq-remove]')) {
            row.remove();

            return;
        }
        const move = event.target.closest('[data-faq-move]');
        if (move && move.dataset.faqMove === '-1' && row.previousElementSibling) {
            list.insertBefore(row, row.previousElementSibling);
            move.focus();
        } else if (move && move.dataset.faqMove === '1' && row.nextElementSibling) {
            list.insertBefore(row.nextElementSibling, row);
            move.focus();
        }
    });
})();
