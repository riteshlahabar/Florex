/**
 * The photos inside each variant row of the product form
 * (admin/catalog/products/variant-photos): move a saved photo earlier or
 * later, dim a removed one, and refuse more than the limit (data-max).
 *
 * The posted order of `photos[]` is the order on the page, so moving is only
 * moving the element. The server checks the limit too (ProductRequest and
 * SyncVariantPhotosAction); this saves choosing photos that would be refused.
 * Previews and reducing large photos stay with image-upload.js.
 */
(function () {
    'use strict';

    function boxOf(element) {
        return element.closest('[data-variant-photos]');
    }

    function maxOf(box) {
        return Number(box.dataset.max) || 5;
    }

    function keptCount(box) {
        return box.querySelectorAll('[data-photo-keep]:checked').length;
    }

    function newInput(box) {
        return box.querySelector('input[type="file"]');
    }

    function message(box, text) {
        box.querySelector('[data-photo-limit]')?.remove();
        if (!text) {
            return;
        }
        const note = document.createElement('div');
        note.dataset.photoLimit = '';
        note.className = 'invalid-feedback d-block';
        note.setAttribute('role', 'alert');
        note.textContent = text;
        box.append(note);
    }

    function limitText(box, room) {
        const max = maxOf(box);

        return 'A variant can have at most ' + max + ' photos.'
            + (room > 0 ? ' Only the first ' + room + ' chosen ' + (room === 1 ? 'was' : 'were') + ' kept.' : ' Remove one first to add another.');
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
        message(box, limitText(box, room));
    }

    function showMoves(box) {
        const tiles = Array.from(box.querySelectorAll('[data-saved-photo]'));
        tiles.forEach(function (tile, index) {
            tile.querySelector('[data-photo-move="-1"]').hidden = index === 0;
            tile.querySelector('[data-photo-move="1"]').hidden = index === tiles.length - 1;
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
            fitNewFiles(target);

            return;
        }
        if (!target.matches('[data-photo-keep]')) {
            return;
        }
        // Keeping a removed photo again must not go over the limit either.
        const chosen = newInput(box).files.length;
        if (target.checked && keptCount(box) + chosen > maxOf(box)) {
            target.checked = false;
            message(box, 'A variant can have at most ' + maxOf(box) + ' photos. Remove one first to keep this one.');

            return;
        }
        message(box, '');
        target.closest('[data-saved-photo]').classList.toggle('opacity-25', !target.checked);
    }, true);

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-photo-move]');
        if (!button) {
            return;
        }
        const tile = button.closest('[data-saved-photo]');
        if (button.dataset.photoMove === '-1' && tile.previousElementSibling) {
            tile.parentElement.insertBefore(tile, tile.previousElementSibling);
        } else if (button.dataset.photoMove === '1' && tile.nextElementSibling) {
            tile.parentElement.insertBefore(tile.nextElementSibling, tile);
        }
        showMoves(boxOf(tile));
        button.hidden ? tile.querySelector('[data-photo-move]:not([hidden])')?.focus() : button.focus();
    });

    document.querySelectorAll('[data-variant-photos]').forEach(showMoves);
})();
