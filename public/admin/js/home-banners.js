/**
 * The saved banners of a banner slider section (admin/content/home/banners-field):
 * move a saved banner earlier or later, dim a removed one, and refuse more
 * than the limit (data-max). Same approach as variant-photos.js. New banners'
 * cards are home-banner-cards.js.
 *
 * The posted order of `banners[]` is the order on the page, so moving is only
 * moving the element. The server checks the limit too (HomeSectionRequest and
 * SyncSectionBannersAction); this saves choosing banners that would be refused.
 * Previews and reducing large photos stay with image-upload.js.
 */
(function () {
    'use strict';

    function boxOf(element) {
        return element.closest('[data-home-banners]');
    }

    function maxOf(box) {
        return Number(box.dataset.max) || 10;
    }

    function keptCount(box) {
        return box.querySelectorAll('[data-banner-keep]:checked').length;
    }

    function message(box, text) {
        box.querySelector('[data-banner-limit]')?.remove();
        if (!text) {
            return;
        }
        const note = document.createElement('div');
        note.dataset.bannerLimit = '';
        note.className = 'invalid-feedback d-block';
        note.setAttribute('role', 'alert');
        note.textContent = text;
        box.append(note);
    }

    /** Keeps only as many new files as there is room for. */
    function fitNewFiles(input) {
        const box = boxOf(input);
        const files = Array.from(input.files);
        const room = Math.max(0, maxOf(box) - keptCount(box));

        if (files.length <= room) {
            message(box, '');

            return;
        }
        const transfer = new DataTransfer();
        files.slice(0, room).forEach(function (file) { transfer.items.add(file); });
        input.files = transfer.files;
        message(box, 'A banner slider can have at most ' + maxOf(box) + ' banners.'
            + (room > 0 ? ' Only the first ' + room + ' chosen ' + (room === 1 ? 'was' : 'were') + ' kept.' : ' Remove one first to add another.'));
    }

    function showMoves(box) {
        const cards = Array.from(box.querySelectorAll('[data-saved-banner]'));
        cards.forEach(function (card, index) {
            card.querySelector('[data-banner-move="-1"]').hidden = index === 0;
            card.querySelector('[data-banner-move="1"]').hidden = index === cards.length - 1;
        });
    }

    // Capture: runs before image-upload.js prepares the files for preview.
    document.addEventListener('change', function (event) {
        const target = event.target;
        const box = target instanceof HTMLInputElement ? boxOf(target) : null;
        if (!box) {
            return;
        }
        if (target.type === 'file') {
            // A card's own mobile image is not a new banner.
            if (target.name === 'banner_files[]') {
                fitNewFiles(target);
            }

            return;
        }
        if (!target.matches('[data-banner-keep]')) {
            return;
        }
        const chosen = box.querySelector('input[type="file"][name="banner_files[]"]').files.length;
        if (target.checked && keptCount(box) + chosen > maxOf(box)) {
            target.checked = false;
            message(box, 'A banner slider can have at most ' + maxOf(box) + ' banners. Remove one first to keep this one.');

            return;
        }
        message(box, '');
        target.closest('[data-saved-banner]').classList.toggle('opacity-50', !target.checked);
    }, true);

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-banner-move]');
        const card = button?.closest('[data-saved-banner]');
        if (!card) {
            return;
        }
        if (button.dataset.bannerMove === '-1' && card.previousElementSibling) {
            card.parentElement.insertBefore(card, card.previousElementSibling);
        } else if (button.dataset.bannerMove === '1' && card.nextElementSibling) {
            card.parentElement.insertBefore(card.nextElementSibling, card);
        }
        showMoves(boxOf(card));
        button.hidden ? card.querySelector('[data-banner-move]:not([hidden])')?.focus() : button.focus();
    });

    document.querySelectorAll('[data-home-banners]').forEach(showMoves);
})();
