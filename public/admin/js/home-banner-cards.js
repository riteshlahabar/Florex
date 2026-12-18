/**
 * The new banners of a banner slider section (admin/content/home/banners-field):
 * one card per chosen file, from the <template>, with its photo, move earlier
 * / later, remove, and its own text fields.
 *
 * The n-th file of `banner_files[]` is saved with `new_banner_text[n]`, so the
 * cards with a photo are numbered in page order and the files follow them.
 * After a refused save the cards come back without photos ("choose again");
 * the next files chosen fill them in order, so the typed text stays with its
 * banner; each card's mobile image input is inside the card, so it is
 * renumbered with it. image-upload.js draws the previews into the hidden strip and
 * announces them; this takes them over instead of new-photos.js.
 */
(function () {
    'use strict';

    function listOf(box) {
        return box.querySelector('[data-new-banners]');
    }

    function inputOf(box) {
        return box.querySelector('input[type="file"][name="banner_files[]"]');
    }

    function cardsOf(box) {
        return Array.from(listOf(box).querySelectorAll('[data-new-banner]'));
    }

    function photoOf(card) {
        return card.querySelector('[data-new-banner-photo] img');
    }

    /** Cards with a photo first, in page order: the order of the files. */
    function ordered(box) {
        const cards = cardsOf(box);

        return cards.filter(photoOf).concat(cards.filter(function (card) { return !photoOf(card); }));
    }

    function hasText(card) {
        return Array.from(card.querySelectorAll('input:not([type="hidden"]):not([type="search"])'))
            .some(function (input) { return input.value.trim() !== ''; })
            || Array.from(card.querySelectorAll('[data-picker-value]')).some(function (input) { return input.value !== ''; });
    }

    function newCard(box) {
        const template = box.querySelector('[data-new-banner-template]');
        listOf(box).append(template.content.cloneNode(true));

        return listOf(box).lastElementChild;
    }

    function setPhoto(card, image) {
        const frame = card.querySelector('[data-new-banner-photo]');
        const old = photoOf(card);
        if (old) {
            URL.revokeObjectURL(old.src);
        }
        if (image) {
            image.removeAttribute('width');
            image.removeAttribute('height');
            image.className = 'b-r-10 object-fit-cover w-100 h-100';
            frame.replaceChildren(image);
        } else {
            const note = document.createElement('div');
            note.className = 'd-flex align-items-center justify-content-center small txt-warning px-2';
            note.textContent = 'Please choose this banner again.';
            frame.replaceChildren(note);
        }
    }

    function renumber(box) {
        ordered(box).forEach(function (card, index) {
            card.querySelectorAll('[name], [id], [for], [aria-describedby], [aria-controls]').forEach(function (element) {
                ['name', 'id', 'for', 'aria-describedby', 'aria-controls'].forEach(function (attribute) {
                    const value = element.getAttribute(attribute);
                    if (value) {
                        element.setAttribute(attribute, value
                            .replace(/^new_banner_text\[[^\]]+\]/, 'new_banner_text[' + index + ']')
                            .replace(/^nb-[^-]+-/, 'nb-' + index + '-'));
                    }
                });
            });
        });
        const cards = cardsOf(box);
        cards.forEach(function (card, index) {
            card.querySelector('[data-banner-move="-1"]').hidden = index === 0;
            card.querySelector('[data-banner-move="1"]').hidden = index === cards.length - 1;
        });
    }

    /** Puts the input's files in the order of the cards with a photo. */
    function syncFiles(box) {
        const input = inputOf(box);
        const files = Array.from(input.files);
        const transfer = new DataTransfer();
        cardsOf(box).filter(photoOf).forEach(function (card, index) {
            transfer.items.add(files[Number(card.dataset.file)]);
            card.dataset.file = String(index);
        });
        input.files = transfer.files;
    }

    // Capture, and stop it: new-photos.js would make plain tiles of these.
    document.addEventListener('photos:previewed', function (event) {
        const box = event.target.closest('[data-home-banners]');
        if (!box) {
            return;
        }
        event.stopPropagation();

        const images = Array.from(event.target.querySelectorAll('img'));
        const cards = ordered(box);
        images.forEach(function (image, index) {
            const card = cards[index] || newCard(box);
            setPhoto(card, image);
            card.dataset.file = String(index);
        });
        cards.slice(images.length).forEach(function (card) {
            if (hasText(card)) {
                setPhoto(card, null);
                delete card.dataset.file;
            } else {
                card.remove();
            }
        });
        renumber(box);
    }, true);

    document.addEventListener('click', function (event) {
        const control = event.target.closest('[data-banner-move], [data-new-banner-remove]');
        const card = control?.closest('[data-new-banner]');
        if (!card) {
            return;
        }
        const box = card.closest('[data-home-banners]');

        if (control.matches('[data-new-banner-remove]')) {
            const photo = photoOf(card);
            if (photo) {
                URL.revokeObjectURL(photo.src);
                card.dataset.file = '-1';
            }
            card.remove();
            const input = inputOf(box);
            const files = Array.from(input.files);
            if (photo) {
                const transfer = new DataTransfer();
                cardsOf(box).filter(photoOf).forEach(function (each, index) {
                    transfer.items.add(files[Number(each.dataset.file)]);
                    each.dataset.file = String(index);
                });
                input.files = transfer.files;
            }
            renumber(box);
            (listOf(box).querySelector('[data-new-banner] button:not([hidden])') || input).focus();

            return;
        }

        if (control.dataset.bannerMove === '-1' && card.previousElementSibling) {
            card.parentElement.insertBefore(card, card.previousElementSibling);
        } else if (control.dataset.bannerMove === '1' && card.nextElementSibling) {
            card.parentElement.insertBefore(card.nextElementSibling, card);
        }
        syncFiles(box);
        renumber(box);
        control.hidden ? card.querySelector('[data-banner-move]:not([hidden])')?.focus() : control.focus();
    });

    // A card's mobile image chosen (again): its "choose again" note has done its job.
    document.addEventListener('change', function (event) {
        const input = event.target;
        if (input instanceof HTMLInputElement && input.type === 'file' && /\[mobile_image\]$/.test(input.name) && input.files.length > 0) {
            input.parentElement.querySelector('[data-photo-again]')?.remove();
        }
    });

    document.querySelectorAll('[data-home-banners]').forEach(renumber);
})();
