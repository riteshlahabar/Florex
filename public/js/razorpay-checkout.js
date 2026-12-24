/*
 | Pay now, on the order-received and order detail pages
 | (resources/views/storefront/order/payment.blade.php). Served as it is, not
 | part of the Vite bundle.
 |
 | 1. asks the server to open the payment, which checks the order can be paid;
 | 2. shows Razorpay Checkout with what the server answered;
 | 3. posts Razorpay's result back. Only the server decides the order is paid.
 */
(function () {
    'use strict';

    var CHECKOUT_URL = 'https://checkout.razorpay.com/v1/checkout.js';

    var root = document.querySelector('[data-razorpay]');

    if (!root || !window.fetch) {
        return;
    }

    var form = root.querySelector('[data-razorpay-pay]');
    var verifyForm = root.querySelector('[data-razorpay-verify]');
    var button = form.querySelector('button');
    var message = root.querySelector('[data-razorpay-message]');

    function say(text) {
        message.textContent = text;
        message.hidden = text === '';
    }

    function busy(isBusy) {
        button.disabled = isBusy;
    }

    function stop(text) {
        busy(false);
        say(text);
    }

    function loadCheckout() {
        return new Promise(function (resolve, reject) {
            if (window.Razorpay) {
                resolve();
                return;
            }

            var script = document.createElement('script');
            script.src = CHECKOUT_URL;
            script.onload = resolve;
            script.onerror = function () {
                script.remove();
                reject(new Error('The payment window could not be loaded. Please check your connection and try again.'));
            };
            document.head.appendChild(script);
        });
    }

    function openPayment() {
        return fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (body) {
                if (!response.ok) {
                    throw new Error((body.error && body.error.message) || 'The payment could not be started. Please reload the page and try again.');
                }

                return body.data.payment;
            });
        }, function () {
            throw new Error('You seem to be offline. Please check your connection and try again.');
        });
    }

    function sendResult(result) {
        say('Checking your payment. Please do not close this page.');

        ['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature'].forEach(function (name) {
            verifyForm.elements[name].value = result[name] || '';
        });
        verifyForm.submit();
    }

    function showCheckout(payment) {
        var failure = '';
        var options = {
            key: payment.key_id,
            order_id: payment.razorpay_order_id,
            amount: payment.amount_paise,
            currency: payment.currency,
            name: payment.name,
            description: 'Order ' + payment.order_number,
            prefill: payment.prefill,
            handler: sendResult,
            modal: {
                ondismiss: function () {
                    stop(failure || 'You closed the payment before it was done, so the order is not paid. You can pay again.');
                },
            },
        };

        var secondsLeft = payment.expires_at ? Math.floor((new Date(payment.expires_at) - new Date()) / 1000) : 0;

        if (secondsLeft > 0) {
            options.timeout = secondsLeft;
        }

        var checkout = new window.Razorpay(options);

        checkout.on('payment.failed', function (response) {
            var reason = (response.error && response.error.description) || '';

            failure = ('The payment did not go through. You can try again. ' + reason).trim();
        });

        say('');
        checkout.open();
    }

    function pay() {
        busy(true);
        say('Opening the payment...');

        openPayment().then(function (payment) {
            if (!payment.required) {
                // Paid after all: the page will say so.
                window.location.reload();
                return undefined;
            }

            if (!payment.razorpay_order_id) {
                throw new Error('The payment service is not answering. Please try again in a minute.');
            }

            return loadCheckout().then(function () {
                showCheckout(payment);
            });
        }).catch(function (error) {
            stop(error.message);
        });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        pay();
    });

    if (form.hasAttribute('data-autostart')) {
        pay();
    }
})();
