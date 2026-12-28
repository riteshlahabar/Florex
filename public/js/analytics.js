/*
 | Google Analytics 4 (resources/views/components/storefront/analytics.blade.php).
 | Served as it is, not part of the Vite bundle, and only on pages where an admin
 | has entered a measurement ID.
 |
 | 1. asks the visitor, and loads nothing from Google until they accept;
 | 2. reports the page without its query string, except advertising tags;
 | 3. sends the events the server put on the page.
 */
(function () {
    'use strict';

    var CHOICE = 'florex.analytics';
    var AD_TAG = /^(utm_[a-z_]+|gclid|gbraid|wbraid)$/;
    var PRIVATE_PATH = /\/(account|order|login|register)(\/|$)/;

    var source = document.getElementById('analytics-data');
    var ask = document.querySelector('[data-analytics-ask]');
    var change = document.querySelector('[data-analytics-change]');

    if (!source || !ask || !change || !window.URL || !window.URLSearchParams) {
        return;
    }

    var data = JSON.parse(source.textContent);
    var started = false;

    // Storage is blocked in some private windows: then nothing is remembered.
    function read(store, key) {
        try { return window[store].getItem(key); } catch (e) { return null; }
    }

    function write(store, key, value) {
        try { window[store].setItem(key, value); return true; } catch (e) { return false; }
    }

    function clean(address, path) {
        var url;

        try { url = new URL(address); } catch (e) { return ''; }

        var kept = new URLSearchParams();

        url.searchParams.forEach(function (value, name) {
            if (AD_TAG.test(name)) {
                kept.append(name, value);
            }
        });

        if (path) {
            url.pathname = path;
        } else if (url.origin === window.location.origin && PRIVATE_PATH.test(url.pathname)) {
            url.pathname = '/';
        }

        url.search = kept.toString();
        url.hash = '';

        return url.toString();
    }

    function gtag() {
        window.dataLayer.push(arguments);
    }

    function send(event) {
        if (event.once) {
            var store = event.forever ? 'localStorage' : 'sessionStorage';
            var key = CHOICE + '.' + event.once;

            // Not remembered means not sent: a purchase counted twice is worse than one missed.
            if (read(store, key) || !write(store, key, '1')) {
                return;
            }
        }

        gtag('event', event.name, event.params);
    }

    function start() {
        window['ga-disable-' + data.id] = false;

        if (started) {
            return;
        }

        started = true;
        window.dataLayer = window.dataLayer || [];

        gtag('js', new Date());
        gtag('config', data.id, {
            page_location: clean(window.location.href, data.mask && data.mask.path),
            page_title: data.mask ? data.mask.title : document.title,
            page_referrer: document.referrer ? clean(document.referrer) : '',
            allow_google_signals: false,
            allow_ad_personalization_signals: false
        });

        data.events.forEach(send);

        var script = document.createElement('script');
        script.async = true;
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(data.id);
        document.head.appendChild(script);
    }

    function stop() {
        window['ga-disable-' + data.id] = true;

        // Google's own cookies, on this host and on the domain above it.
        document.cookie.split(';').forEach(function (cookie) {
            var name = cookie.split('=')[0].trim();

            if (!/^_ga(_|$)/.test(name)) {
                return;
            }

            var parts = window.location.hostname.split('.');

            document.cookie = name + '=; Max-Age=0; path=/';

            while (parts.length > 1) {
                document.cookie = name + '=; Max-Age=0; path=/; domain=.' + parts.join('.');
                parts.shift();
            }
        });
    }

    function show(asking) {
        ask.hidden = !asking;
        change.hidden = asking;
    }

    function apply(choice) {
        show(false);

        if (choice === 'yes') {
            start();
        } else {
            stop();
        }
    }

    ask.addEventListener('click', function (event) {
        var button = event.target.closest('[data-analytics-choice]');

        if (button) {
            write('localStorage', CHOICE, button.getAttribute('data-analytics-choice'));
            apply(button.getAttribute('data-analytics-choice'));
        }
    });

    change.addEventListener('click', function () {
        show(true);
    });

    var saved = read('localStorage', CHOICE);

    if (saved === 'yes' || saved === 'no') {
        apply(saved);
    } else {
        show(true);
    }
})();
