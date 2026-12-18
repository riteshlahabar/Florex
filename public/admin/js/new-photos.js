/**
 * New photos chosen in an input that takes several (variant photos, product
 * galleries, banners): each preview gets move earlier / later and remove, the
 * same controls a saved photo has, so a photo can be dropped or reordered
 * before the first save.
 *
 * The files are sent in the input's order, so moving or removing a preview
 * moves or removes that file in the input too. image-upload.js draws the
 * previews and announces them with `photos:previewed`; the server still checks
 * every photo and the limits.
 */
(function () {
    'use strict';

    function inputOf(strip) {
        return strip.closest('[data-image-upload]')?.querySelector('input[type="file"]');
    }

    function button(label, text, data, extra) {
        const element = document.createElement('button');
        element.type = 'button';
        element.className = 'btn btn-sm px-2 py-0 ' + extra;
        element.setAttribute('aria-label', label);
        element.textContent = text;
        Object.assign(element.dataset, data);

        return element;
    }

    function tile(image) {
        const box = document.createElement('div');
        box.className = 'border b-r-10 p-1 text-center';
        box.style.width = '98px';
        box.dataset.newPhoto = '';
        image.width = 88;
        image.height = 88;
        image.classList.remove('border');

        const controls = document.createElement('div');
        controls.className = 'd-flex justify-content-center gap-1 mt-1';
        controls.append(
            button('Move earlier', '\u2190', { newPhotoMove: '-1' }, 'btn-light'),
            button('Move later', '\u2192', { newPhotoMove: '1' }, 'btn-light'),
            button('Remove this photo', '\u00d7', { newPhotoRemove: '' }, 'btn-outline-danger'),
        );
        box.append(image, controls);

        return box;
    }

    function showMoves(strip) {
        const tiles = Array.from(strip.querySelectorAll('[data-new-photo]'));
        tiles.forEach(function (each, index) {
            each.querySelector('[data-new-photo-move="-1"]').hidden = index === 0;
            each.querySelector('[data-new-photo-move="1"]').hidden = index === tiles.length - 1;
        });
    }

    /** Puts the input's files in the order of the tiles, from their old positions. */
    function syncFiles(input, order) {
        const files = Array.from(input.files);
        const transfer = new DataTransfer();
        order.forEach(function (index) { transfer.items.add(files[index]); });
        input.files = transfer.files;
    }

    document.addEventListener('photos:previewed', function (event) {
        const strip = event.target;
        Array.from(strip.children).forEach(function (child, index) {
            if (child instanceof HTMLImageElement) {
                const wrapped = tile(child);
                wrapped.dataset.newPhoto = String(index);
                strip.append(wrapped);
            }
        });
        showMoves(strip);
    });

    document.addEventListener('click', function (event) {
        const control = event.target.closest('[data-new-photo-move], [data-new-photo-remove]');
        const current = control?.closest('[data-new-photo]');
        const strip = current?.parentElement;
        const input = strip ? inputOf(strip) : null;
        if (!input) {
            return;
        }

        if (control.matches('[data-new-photo-remove]')) {
            URL.revokeObjectURL(current.querySelector('img').src);
            current.remove();
        } else if (control.dataset.newPhotoMove === '-1' && current.previousElementSibling) {
            strip.insertBefore(current, current.previousElementSibling);
        } else if (control.dataset.newPhotoMove === '1' && current.nextElementSibling) {
            strip.insertBefore(current.nextElementSibling, current);
        }

        const tiles = Array.from(strip.querySelectorAll('[data-new-photo]'));
        syncFiles(input, tiles.map(function (each) { return Number(each.dataset.newPhoto); }));
        tiles.forEach(function (each, index) { each.dataset.newPhoto = String(index); });
        showMoves(strip);

        if (!strip.contains(control) || control.hidden) {
            (strip.querySelector('[data-new-photo] button:not([hidden])') || input).focus();
        }
    });
})();
