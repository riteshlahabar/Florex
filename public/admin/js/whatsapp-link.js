/*
 * Settings > WhatsApp: shows whether the number is connected, and the QR code
 * while it is not. Asks again every five seconds, because a QR code expires
 * and because the page should turn to "Connected" by itself after the scan.
 */
(function () {
    'use strict';

    var EVERY = 5000;

    document.querySelectorAll('[data-whatsapp-link]').forEach(function (card) {
        var state = card.querySelector('[data-state]');
        var qr = card.querySelector('[data-qr]');
        var disconnect = card.querySelector('[data-disconnect]');

        function show(status) {
            if (status.connected) {
                state.textContent = 'Connected' + (status.number ? ' to ' + status.number : '') + '.';
            } else {
                state.textContent = status.problem || (status.qr ? 'Not connected.' : 'Not connected. Preparing the QR code…');
            }

            qr.classList.toggle('d-none', !status.qr);
            disconnect.classList.toggle('d-none', !status.connected);

            if (status.qr) {
                qr.querySelector('img').src = status.qr;
            }

            return status.configured;
        }

        function check() {
            if (document.hidden) {
                setTimeout(check, EVERY);

                return;
            }

            fetch(card.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error(String(response.status));
                    }

                    return response.json();
                })
                .then(show)
                .catch(function () {
                    state.textContent = 'The connection could not be checked. Trying again…';

                    return true;
                })
                .then(function (again) {
                    if (again) {
                        setTimeout(check, EVERY);
                    }
                });
        }

        check();
    });
})();
