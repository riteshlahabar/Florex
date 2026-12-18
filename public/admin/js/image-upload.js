/**
 * Every image input in the admin panel: preview, and reduce a large photo in
 * the browser before it is sent.
 *
 * Stored images are always under 2 MB, and PHP drops a larger file before
 * Laravel can say anything about it, so the work happens here. The server
 * still checks (App\Support\Images\ImageStore); this only saves people from
 * having to resize a phone photo themselves.
 *
 * A plain file, not part of the Vite build, like the rest of the panel's
 * scripts. Limits come from data attributes on its own <script> tag.
 */
(function () {
    'use strict';

    const script = document.currentScript;
    const MAX_BYTES = Number(script.dataset.maxBytes);
    const FORM_BYTES = Number(script.dataset.formBytes);
    // PHP's max_file_uploads: it drops any file beyond this without a word.
    const MAX_FILES = Number(script.dataset.maxFiles) || 0;
    const TARGET_BYTES = Math.floor(MAX_BYTES * 0.9);
    // Room for the text fields and the multipart wrapping around each part.
    const FORM_OVERHEAD = 256 * 1024;

    // Beyond these a tab can freeze or run out of memory while decoding.
    const MAX_SOURCE_BYTES = 25 * 1024 * 1024;
    const MAX_SOURCE_PIXELS = 120 * 1000 * 1000;

    const SIDES = [2000, 1600, 1280, 960];
    const QUALITIES = [0.9, 0.85, 0.8, 0.75, 0.7, 0.6];
    const TYPES = { 'image/jpeg': '.jpg', 'image/png': '.png', 'image/webp': '.webp' };

    /** Latest job per input, so a second choice overrules a slow first one. */
    const jobs = new WeakMap();
    /** Forms with photos still being reduced: form => number of jobs. */
    const busy = new Map();

    class PhotoError extends Error {}

    function isImageInput(input) {
        return input instanceof HTMLInputElement && input.type === 'file' && input.accept.includes('image/');
    }

    function size(bytes) {
        return bytes >= 1024 * 1024
            ? (bytes / 1024 / 1024).toFixed(1) + ' MB'
            : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function rename(name, type) {
        return name.replace(/\.[^.]*$/, '') + TYPES[type];
    }

    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(file);
            const image = new Image();
            image.onload = function () { resolve({ image: image, url: url }); };
            image.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new PhotoError('This file could not be read as a photo. Please choose a JPG, PNG or WebP photo.'));
            };
            image.src = url;
        });
    }

    /** drawImage applies the photo's orientation tag, so the result is upright. */
    function draw(image, side) {
        const scale = Math.min(1, side / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        const context = canvas.getContext('2d');
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        return canvas;
    }

    function hasTransparency(canvas) {
        const pixels = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
        for (let i = 3; i < pixels.length; i += 4) {
            if (pixels[i] < 255) {
                return true;
            }
        }

        return false;
    }

    function encode(canvas, type, quality) {
        return new Promise(function (resolve) { canvas.toBlob(resolve, type, quality); });
    }

    async function reduce(file, image, target) {
        let type = null;

        for (const side of SIDES) {
            const canvas = draw(image, side);
            // JPEG has no transparency, so a see-through image becomes WebP.
            type ??= file.type !== 'image/jpeg' && hasTransparency(canvas) ? 'image/webp' : 'image/jpeg';

            for (const quality of QUALITIES) {
                const blob = await encode(canvas, type, quality);
                if (blob && blob.size <= target) {
                    return new File([blob], rename(file.name, blob.type), { type: blob.type, lastModified: file.lastModified });
                }
                // Safari cannot write WebP and returns a PNG, whose size does
                // not depend on quality: go straight to a smaller size.
                if (blob && blob.type === 'image/png') {
                    break;
                }
            }
        }

        throw new PhotoError('This photo could not be reduced to under 2 MB. Please choose a smaller one.');
    }

    async function prepare(file) {
        if (!TYPES[file.type]) {
            throw new PhotoError('This must be a JPG, PNG or WebP photo.');
        }
        if (file.size > MAX_SOURCE_BYTES) {
            throw new PhotoError('This photo is ' + size(file.size) + ', which is too large to reduce here. Please choose one under 25 MB.');
        }

        const loaded = await loadImage(file);
        const image = loaded.image;

        try {
            if (file.size <= MAX_BYTES) {
                // Chrome on Windows saves some JPEGs as .jfif, a name the server
                // refuses. Same bytes, usual name.
                return /\.(jpe?g|png|webp)$/i.test(file.name)
                    ? file
                    : new File([file], rename(file.name, file.type), { type: file.type, lastModified: file.lastModified });
            }
            if (image.naturalWidth * image.naturalHeight > MAX_SOURCE_PIXELS) {
                throw new PhotoError('This photo is ' + image.naturalWidth + ' x ' + image.naturalHeight + ' pixels, which is too large to reduce here. Please choose a smaller one.');
            }

            return await reduce(file, image, TARGET_BYTES);
        } finally {
            URL.revokeObjectURL(loaded.url);
        }
    }

    /** A photo already prepared, made small enough for a form with many photos. */
    async function shrink(file, target) {
        const loaded = await loadImage(file);

        try {
            return await reduce(file, loaded.image, target);
        } finally {
            URL.revokeObjectURL(loaded.url);
        }
    }

    function setFiles(input, files) {
        const transfer = new DataTransfer();
        files.forEach(function (file) { transfer.items.add(file); });
        input.files = transfer.files;
    }

    function clearMessages(input) {
        input.parentElement.querySelectorAll('[data-image-message]').forEach(function (node) { node.remove(); });

        // The server's message about the previous file no longer applies.
        const old = document.getElementById(input.getAttribute('aria-describedby') || '');
        if (old && old.classList.contains('invalid-feedback')) {
            old.remove();
        }
        input.removeAttribute('aria-invalid');
    }

    function say(input, text, isError) {
        clearMessages(input);
        const note = document.createElement('div');
        note.dataset.imageMessage = '';
        note.className = isError ? 'invalid-feedback d-block' : 'form-text';
        note.setAttribute('role', isError ? 'alert' : 'status');
        note.textContent = text;
        input.insertAdjacentElement('afterend', note);
        if (isError) {
            input.setAttribute('aria-invalid', 'true');
        }
    }

    function preview(input, files) {
        const box = input.closest('[data-image-upload]');
        const strip = box?.querySelector('[data-previews]');
        if (strip) {
            thumbnails(strip, files);

            return;
        }

        const image = box?.querySelector('[data-preview]');
        if (!image) {
            return;
        }
        // Remember the saved image, to go back to it if the choice is refused.
        image.dataset.saved ??= image.getAttribute('src') || '';
        if (image.src.startsWith('blob:')) {
            URL.revokeObjectURL(image.src);
        }
        image.src = files.length > 0 ? URL.createObjectURL(files[0]) : image.dataset.saved;
        image.classList.toggle('d-none', files.length === 0 && image.dataset.saved === '');
    }

    /** One thumbnail per chosen file, for an input that takes several. */
    function thumbnails(strip, files) {
        strip.querySelectorAll('img').forEach(function (image) { URL.revokeObjectURL(image.src); });
        strip.replaceChildren(...files.map(function (file) {
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = file.name;
            image.width = 60;
            image.height = 60;
            image.className = 'b-r-10 border object-fit-cover';

            return image;
        }));
        // new-photos.js adds remove and move to each thumbnail.
        strip.dispatchEvent(new CustomEvent('photos:previewed', { bubbles: true }));
    }

    function submitButtons(form) {
        return Array.from(form.elements).filter(function (element) { return element.type === 'submit'; });
    }

    function setBusy(form, change) {
        if (!form) {
            return;
        }
        const count = (busy.get(form) || 0) + change;
        if (count > 0) {
            busy.set(form, count);
        } else {
            busy.delete(form);
        }
        submitButtons(form).forEach(function (button) { button.disabled = count > 0; });
    }

    function sum(files) {
        return files.reduce(function (total, file) { return total + file.size; }, 0);
    }

    function reasonFor(error) {
        return error instanceof PhotoError ? error.message : 'This photo could not be prepared. Please choose another one.';
    }

    function reducedNote(before, after, count) {
        return (count > 1 ? 'Reduced ' + count + ' photos from ' : 'Reduced from ') + size(sum(before)) + ' to ' + size(sum(after)) + '.';
    }

    async function choose(input) {
        const files = Array.from(input.files);
        const job = {};
        jobs.set(input, job);
        clearMessages(input);

        if (files.length === 0) {
            preview(input, []);

            return;
        }

        const form = input.form;
        setBusy(form, 1);
        if (files.some(function (file) { return file.size > MAX_BYTES; })) {
            say(input, files.length > 1 ? 'Reducing the photos...' : 'Reducing the photo...', false);
        }

        try {
            const ready = [];
            const before = [];
            const after = [];
            const problems = [];

            // One at a time: decoding several large photos together can exhaust the tab.
            for (const file of files) {
                try {
                    const photo = await prepare(file);
                    ready.push(photo);
                    if (photo.size < file.size) {
                        before.push(file);
                        after.push(photo);
                    }
                } catch (error) {
                    problems.push((files.length > 1 ? file.name + ': ' : '') + reasonFor(error));
                }
                if (jobs.get(input) !== job) {
                    return;
                }
            }

            // Only the good ones stay, so a photo the server would refuse is never sent.
            if (ready.length !== files.length || ready.some(function (photo, index) { return photo !== files[index]; })) {
                setFiles(input, ready);
            }
            preview(input, ready);

            if (problems.length > 0) {
                say(input, problems.join(' '), true);
            } else if (after.length > 0) {
                say(input, reducedNote(before, after, after.length), false);
            } else {
                clearMessages(input);
            }
        } finally {
            setBusy(form, -1);
        }
    }

    function chosenInputs(form) {
        return Array.from(form.elements).filter(function (element) {
            return element.type === 'file' && element.files.length > 0;
        });
    }

    function filesOf(inputs) {
        return inputs.flatMap(function (input) { return Array.from(input.files); });
    }

    function complain(input, text) {
        say(input, text, true);
        input.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }

    /**
     * Makes the form's photos small enough to travel together, then sends it.
     * A photo is taken off only when it cannot be reduced far enough; the form
     * is then left open, so nothing goes missing unnoticed.
     */
    async function fitAndSubmit(form, submitter, inputs, available) {
        const budget = Math.floor(available / filesOf(inputs).length);
        let removedFrom = null;

        setBusy(form, 1);
        try {
            for (const input of inputs) {
                const files = Array.from(input.files);
                if (!files.some(function (file) { return file.size > budget; })) {
                    continue;
                }
                say(input, 'Reducing so that the photos can be sent together...', false);
                const kept = [];
                const removed = [];
                for (const file of files) {
                    try {
                        kept.push(file.size > budget ? await shrink(file, budget) : file);
                    } catch (error) {
                        removed.push(file.name);
                    }
                }
                setFiles(input, kept);
                preview(input, kept);
                if (removed.length > 0) {
                    say(input, 'The photos are too large to send together, so ' + removed.join(', ') + ' was taken off. Save now, then add it after.', true);
                    removedFrom ??= input;
                } else {
                    say(input, reducedNote(files, kept, files.length), false);
                }
            }
        } finally {
            setBusy(form, -1);
        }

        if (removedFrom) {
            removedFrom.scrollIntoView({ block: 'center', behavior: 'smooth' });

            return;
        }
        form.requestSubmit(submitter);
    }

    document.addEventListener('change', function (event) {
        if (isImageInput(event.target)) {
            choose(event.target);
        }
    });

    // Capture, and stop everything else: a form's own submit listener must only
    // see the submit that is really going to the server.
    document.addEventListener('submit', function (event) {
        const form = event.target;
        const stop = function () {
            event.preventDefault();
            event.stopImmediatePropagation();
        };

        // The buttons are off meanwhile; this covers Enter in a text field.
        if (busy.has(form)) {
            stop();

            return;
        }

        const inputs = chosenInputs(form);
        const images = inputs.filter(isImageInput);
        if (images.length === 0) {
            return;
        }

        const count = filesOf(inputs).length;
        if (MAX_FILES > 0 && count > MAX_FILES) {
            stop();
            complain(images[images.length - 1], 'This form has ' + count + ' photos and the server accepts ' + MAX_FILES
                + ' at once. Choose fewer here, save, then add the rest after.');

            return;
        }

        const available = FORM_BYTES - FORM_OVERHEAD;
        if (FORM_BYTES > 0 && count > 1 && sum(filesOf(images)) > available) {
            stop();
            fitAndSubmit(form, event.submitter, images, available);
        }
    }, true);
})();
