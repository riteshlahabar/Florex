/**
 * Where a banner's button goes (admin/content/home/banner-card): the
 * "Button opens" choice shows the product search, the category search or the
 * link field; a search lists matches from the server (BannerLinkSearchController)
 * and picking one fills the hidden id. Typing again clears the pick until
 * another is chosen. The server checks the pick exists and saves its page.
 */
(function () {
    'use strict';

    const timers = new WeakMap();

    function pickerOf(element) {
        return element.closest('[data-link-picker]');
    }

    function close(picker) {
        const list = picker.querySelector('[data-picker-list]');
        list.hidden = true;
        picker.querySelector('[data-picker-search]').setAttribute('aria-expanded', 'false');
    }

    function option(text, id) {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'list-group-item list-group-item-action py-1 small';
        item.setAttribute('role', 'option');
        item.textContent = text;
        if (id === null) {
            item.disabled = true;
        } else {
            item.dataset.pickerOption = String(id);
        }

        return item;
    }

    async function search(picker) {
        const input = picker.querySelector('[data-picker-search]');
        const list = picker.querySelector('[data-picker-list]');
        const url = picker.dataset.url + '&q=' + encodeURIComponent(input.value.trim());
        let results = [];
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            results = response.ok ? await response.json() : [];
        } catch (error) {
            results = [];
        }
        if (document.activeElement !== input) {
            return;
        }
        list.replaceChildren(...(results.length > 0
            ? results.map(function (result) { return option(result.label, result.id); })
            : [option('No matches', null)]));
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function later(picker) {
        clearTimeout(timers.get(picker));
        timers.set(picker, setTimeout(function () { search(picker); }, 250));
    }

    function choose(picker, item) {
        picker.querySelector('[data-picker-value]').value = item.dataset.pickerOption;
        const input = picker.querySelector('[data-picker-search]');
        input.value = item.textContent;
        close(picker);
        input.focus();
    }

    document.addEventListener('change', function (event) {
        const select = event.target.closest('[data-link-to]');
        if (!select) {
            return;
        }
        select.closest('[data-new-banner], [data-saved-banner]').querySelectorAll('[data-link-target]').forEach(function (field) {
            field.hidden = field.dataset.linkTarget !== select.value;
        });
    });

    document.addEventListener('input', function (event) {
        const input = event.target.closest('[data-picker-search]');
        if (input) {
            pickerOf(input).querySelector('[data-picker-value]').value = '';
            later(pickerOf(input));
        }
    });

    document.addEventListener('focusin', function (event) {
        const input = event.target.closest('[data-picker-search]');
        if (input && input.getAttribute('aria-expanded') !== 'true') {
            search(pickerOf(input));
        }
    });

    document.addEventListener('focusout', function (event) {
        const picker = pickerOf(event.target);
        if (picker && !picker.contains(event.relatedTarget)) {
            close(picker);
        }
    });

    // Mousedown, so the list is still there when the click lands.
    document.addEventListener('mousedown', function (event) {
        const item = event.target.closest('[data-picker-option]');
        if (item) {
            event.preventDefault();
            choose(pickerOf(item), item);
        }
    });

    document.addEventListener('keydown', function (event) {
        const picker = pickerOf(event.target);
        if (!picker) {
            return;
        }
        const items = Array.from(picker.querySelectorAll('[data-picker-option]'));
        const list = picker.querySelector('[data-picker-list]');
        const at = items.indexOf(document.activeElement);

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (list.hidden) {
                search(picker);

                return;
            }
            const next = event.key === 'ArrowDown' ? Math.min(items.length - 1, at + 1) : at - 1;
            (next >= 0 ? items[next] : picker.querySelector('[data-picker-search]'))?.focus();
        } else if (event.key === 'Enter' && at >= 0) {
            event.preventDefault();
            choose(picker, items[at]);
        } else if (event.key === 'Enter' && !list.hidden) {
            // Enter in the search would send the form half done.
            event.preventDefault();
        } else if (event.key === 'Escape' && !list.hidden) {
            event.preventDefault();
            close(picker);
            picker.querySelector('[data-picker-search]').focus();
        }
    });
})();
