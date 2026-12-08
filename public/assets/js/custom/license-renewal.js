(function () {
    'use strict';

    var CHECKOUT_URL = 'https://checkout.razorpay.com/v1/checkout.js';
    var checkoutScript;
    var planDialog;
    var availablePlans;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    function endpoint(name, fallback) {
        var meta = document.querySelector('meta[name="license-renewal-' + name + '-url"]');
        return meta ? meta.content : fallback;
    }

    async function request(url, options) {
        var response = await fetch(url, Object.assign({
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            }
        }, options || {}));
        var body = await response.json().catch(function () { return {}; });

        if (!response.ok) {
            var validationMessage = body.errors && Object.values(body.errors)[0];
            throw new Error(body.message || (Array.isArray(validationMessage) ? validationMessage[0] : validationMessage) || 'The request could not be completed.');
        }

        // DemoMiddleware answers blocked AJAX requests with HTTP 200 and {error: true}.
        if (body && body.error === true) {
            throw new Error(body.message || 'The request could not be completed.');
        }

        return body;
    }

    function loadCheckout() {
        if (window.Razorpay) return Promise.resolve();
        if (checkoutScript) return checkoutScript;

        checkoutScript = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = CHECKOUT_URL;
            script.async = true;
            script.onload = function () { window.Razorpay ? resolve() : reject(new Error('Razorpay Checkout did not load.')); };
            script.onerror = function () { reject(new Error('Could not load Razorpay Checkout. Check your connection.')); };
            document.head.appendChild(script);
        });

        return checkoutScript;
    }

    function showMessage(link, message, isError) {
        var output = link.parentElement && link.parentElement.querySelector('[data-license-renewal-message]');
        if (!output) {
            output = document.createElement('span');
            output.dataset.licenseRenewalMessage = '';
            output.setAttribute('role', 'status');
            output.className = 'ms-2';
            link.insertAdjacentElement('afterend', output);
        }
        output.textContent = message;
        output.classList.toggle('text-danger', Boolean(isError));
    }

    function setBusy(link, busy) {
        link.dataset.renewalBusy = busy ? '1' : '0';
        link.setAttribute('aria-busy', busy ? 'true' : 'false');
    }

    function getDialog() {
        if (planDialog) return planDialog;
        planDialog = document.createElement('dialog');
        planDialog.className = 'license-plan-dialog';
        planDialog.setAttribute('aria-labelledby', 'license-plan-dialog-title');
        planDialog.innerHTML = '<header class="license-plan-dialog__header"><div><h2 id="license-plan-dialog-title">Choose a renewal plan</h2><p>Select a plan to renew this installation.</p></div><button type="button" class="license-plan-dialog__close" data-close-plan-dialog aria-label="Close">&times;</button></header><div class="license-plan-dialog__body" data-plan-dialog-body></div>';
        planDialog.querySelector('[data-close-plan-dialog]').addEventListener('click', function () { planDialog.close(); });
        planDialog.addEventListener('click', function (event) { if (event.target === planDialog) planDialog.close(); });
        document.body.appendChild(planDialog);
        return planDialog;
    }

    function formatPrice(value) {
        var price = Number(value);
        if (!Number.isFinite(price)) return String(value);
        return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: price % 1 === 0 ? 0 : 2 }).format(price);
    }

    function renderPlans(dialog, plans, link) {
        var body = dialog.querySelector('[data-plan-dialog-body]');
        body.replaceChildren();
        if (!plans.length) {
            body.innerHTML = '<p class="license-plan-dialog__state license-plan-dialog__state--error">No renewal plans are currently available for this product.</p>';
            return;
        }

        var grid = document.createElement('div');
        grid.className = 'license-plan-grid';
        plans.forEach(function (plan) {
            var card = document.createElement('article');
            card.className = 'license-plan-card';
            var name = document.createElement('h3');
            name.textContent = plan.plan_name;
            var price = document.createElement('div');
            price.className = 'license-plan-card__price';
            price.textContent = formatPrice(plan.plan_price);
            var duration = document.createElement('p');
            duration.className = 'license-plan-card__duration';
            duration.textContent = plan.plan_duration + ' day' + (Number(plan.plan_duration) === 1 ? '' : 's');
            var select = document.createElement('button');
            select.type = 'button';
            select.className = 'btn btn-primary license-plan-card__select';
            select.textContent = 'Select';
            select.addEventListener('click', function () { startPayment(link, plan, dialog, select); });
            card.append(name, price, duration, select);
            grid.appendChild(card);
        });
        body.appendChild(grid);
    }

    async function showPlans(link) {
        var dialog = getDialog();
        var body = dialog.querySelector('[data-plan-dialog-body]');
        if (!dialog.open) dialog.showModal();
        if (availablePlans) return renderPlans(dialog, availablePlans, link);
        body.innerHTML = '<p class="license-plan-dialog__state" role="status">Loading renewal plans&hellip;</p>';
        setBusy(link, true);
        try {
            var response = await request(endpoint('plans', '/license/renewal/plans'));
            availablePlans = Array.isArray(response.data) ? response.data : [];
            renderPlans(dialog, availablePlans, link);
        } catch (error) {
            body.innerHTML = '';
            var message = document.createElement('p');
            message.className = 'license-plan-dialog__state license-plan-dialog__state--error';
            message.textContent = error.message || 'Could not load renewal plans. Please try again.';
            body.appendChild(message);
        } finally {
            setBusy(link, false);
        }
    }

    async function startPayment(link, plan, dialog, selectedButton) {
        var buttons = Array.from(dialog.querySelectorAll('.license-plan-card__select'));
        buttons.forEach(function (button) { button.disabled = true; });
        selectedButton.textContent = 'Preparing payment...';
        setBusy(link, true);
        showMessage(link, 'Preparing secure payment...');

        try {
            var results = await Promise.all([
                request(endpoint('order', '/license/renewal/order'), { method: 'POST', body: JSON.stringify({ plan_id: plan.id }) }),
                loadCheckout()
            ]);
            var order = results[0];
            dialog.close();
            var checkout = new window.Razorpay({
                key: order.key_id,
                amount: order.amount,
                currency: order.currency,
                order_id: order.order_id,
                name: order.name,
                description: order.description,
                image: order.image || undefined,
                prefill: order.prefill || {},
                retry: { enabled: true },
                modal: { ondismiss: function () { setBusy(link, false); showMessage(link, 'Payment cancelled.'); } },
                handler: async function (payment) {
                    showMessage(link, 'Verifying payment...');
                    try {
                        var result = await request(endpoint('verify', '/license/renewal/verify'), {
                            method: 'POST',
                            body: JSON.stringify(Object.assign({}, payment, { plan_id: plan.id }))
                        });
                        showMessage(link, result.message || 'Payment received. License renewed.');
                        window.location.assign(result.redirect || (window.appUrl ? window.appUrl('login') : '/login'));
                    } catch (error) {
                        setBusy(link, false);
                        showMessage(link, error.message || 'Payment verification failed. Please retry.', true);
                    }
                }
            });
            checkout.on('payment.failed', function (response) {
                setBusy(link, false);
                showMessage(link, (response.error && response.error.description) || 'Payment failed. Please try again.', true);
            });
            checkout.open();
        } catch (error) {
            setBusy(link, false);
            showMessage(link, error.message || 'Could not start payment. Please try again.', true);
            buttons.forEach(function (button) { button.disabled = false; });
            selectedButton.textContent = 'Select';
        }
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('#renew-plan-link');
        if (!link) return;
        event.preventDefault();
        if (link.dataset.renewalBusy === '1') return;
        showPlans(link);
    });
}());
