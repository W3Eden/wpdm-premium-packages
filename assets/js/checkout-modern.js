/**
 * Modern Checkout JavaScript
 *
 * Handles AJAX checkout flow with PayPal Smart Buttons integration.
 *
 * @package WPDMPP
 * @version 1.0.0
 */

(function($) {
    'use strict';

    // Exit if config not available
    if (typeof wpdmppCheckout === 'undefined') {
        console.error('WPDMPP Checkout: Configuration not found');
        return;
    }

    const config = wpdmppCheckout;
    let paypalButtonsRendered = false;
    let isProcessing = false;
    let currentOrderId = null; // Track local order ID for PayPal flow

    /**
     * Initialize checkout
     */
    function init() {
        bindEvents();
        initPaymentMethodSelection();

        // Load PayPal SDK if PayPal is selected and available
        if (config.hasPayPal && config.paypalClientId) {
            const selectedMethod = getSelectedPaymentMethod();
            if (selectedMethod === 'Paypal') {
                loadPayPalSDK();
            }
        }
    }

    /**
     * Bind event handlers
     */
    function bindEvents() {
        // Payment method selection
        $(document).on('change', 'input[name="payment_method"]', handlePaymentMethodChange);

        // Submit button
        $(document).on('click', '#checkout-submit', handleCheckoutSubmit);

        // Input validation on blur
        $(document).on('blur', '.wpdmpp-checkout__input', validateField);

        // Clear error on input
        $(document).on('input', '.wpdmpp-checkout__input', function() {
            clearFieldError($(this).attr('name'));
        });
    }

    /**
     * Initialize payment method selection UI
     */
    function initPaymentMethodSelection() {
        const $methods = $('.wpdmpp-checkout__payment-method');
        const $checked = $('input[name="payment_method"]:checked');

        $methods.removeClass('wpdmpp-checkout__payment-method--selected');
        if ($checked.length) {
            $checked.closest('.wpdmpp-checkout__payment-method').addClass('wpdmpp-checkout__payment-method--selected');
        }
    }

    /**
     * Handle payment method change
     */
    function handlePaymentMethodChange(e) {
        const method = $(e.target).val();

        // Update UI
        $('.wpdmpp-checkout__payment-method').removeClass('wpdmpp-checkout__payment-method--selected');
        $(e.target).closest('.wpdmpp-checkout__payment-method').addClass('wpdmpp-checkout__payment-method--selected');

        // Show/hide PayPal buttons
        if (method === 'Paypal' && config.hasPayPal && config.paypalClientId) {
            loadPayPalSDK();
            $('#wpdmpp-paypal-buttons').show();
            $('#checkout-submit').hide();
        } else {
            $('#wpdmpp-paypal-buttons').hide();
            $('#checkout-submit').show();
        }
    }

    /**
     * Load PayPal SDK
     */
    function loadPayPalSDK() {
        if (paypalButtonsRendered) return;
        if (typeof paypal !== 'undefined') {
            renderPayPalButtons();
            return;
        }

        const sdkUrl = `https://www.paypal.com/sdk/js?client-id=${config.paypalClientId}&currency=${config.currencyCode}&intent=capture`;

        loadScript(sdkUrl).then(() => {
            renderPayPalButtons();
        }).catch((err) => {
            console.error('Failed to load PayPal SDK:', err);
            showAlert('error', config.strings.error);
        });
    }

    /**
     * Load external script
     */
    function loadScript(src) {
        return new Promise((resolve, reject) => {
            if (document.querySelector(`script[src="${src}"]`)) {
                resolve();
                return;
            }

            const script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    /**
     * Render PayPal Smart Buttons
     */
    function renderPayPalButtons() {
        if (paypalButtonsRendered || typeof paypal === 'undefined') return;

        const container = document.getElementById('paypal-button-container');
        if (!container) return;

        paypal.Buttons({
            style: {
                layout: 'horizontal',
                color: 'blue',
                shape: 'rect',
                label: 'pay',
                tagline: false
            },

            // Create order
            createOrder: function(data, actions) {
                // Validate form first
                if (!validateForm()) {
                    return Promise.reject(new Error(config.strings.validationError));
                }

                showLoading(true);

                const formData = getFormData();

                return fetch(config.restUrl + '/paypal/create-order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': config.restNonce
                    },
                    body: JSON.stringify(formData)
                })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        throw new Error(result.message || config.strings.error);
                    }
                    // Store local order ID for capture (data is nested in result.data)
                    const data = result.data || result;
                    currentOrderId = data.order_id;
                    return data.paypal_order_id;
                })
                .catch(err => {
                    showLoading(false);
                    showAlert('error', err.message);
                    throw err;
                });
            },

            // On approve - capture payment
            onApprove: function(data, actions) {
                showLoading(true, config.strings.processing);

                return fetch(config.restUrl + '/paypal/capture', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': config.restNonce
                    },
                    body: JSON.stringify({
                        paypal_order_id: data.orderID,
                        order_id: currentOrderId // Use stored local order ID
                    })
                })
                .then(response => response.json())
                .then(result => {
                    showLoading(false);

                    if (result.success) {
                        const data = result.data || result;
                        showAlert('success', result.message || 'Payment completed!');
                        // Redirect to order page
                        const redirectUrl = data.redirect_url || result.redirect_url;
                        if (redirectUrl) {
                            setTimeout(() => {
                                window.location.href = redirectUrl;
                            }, 1000);
                        }
                    } else {
                        showAlert('error', result.message || config.strings.paypalError);
                    }
                })
                .catch(err => {
                    showLoading(false);
                    showAlert('error', config.strings.paypalError);
                    console.error('PayPal capture error:', err);
                });
            },

            // On cancel
            onCancel: function(data) {
                showLoading(false);
                showAlert('warning', config.strings.paypalCancelled || 'Payment cancelled.');
            },

            // On error
            onError: function(err) {
                showLoading(false);
                showAlert('error', config.strings.paypalError);
                console.error('PayPal error:', err);
            }
        }).render('#paypal-button-container');

        paypalButtonsRendered = true;
    }

    /**
     * Handle checkout submit (non-PayPal methods)
     */
    function handleCheckoutSubmit(e) {
        e.preventDefault();

        if (isProcessing) return;

        // Validate form
        if (!validateForm()) {
            return;
        }

        const paymentMethod = getSelectedPaymentMethod();
        if (!paymentMethod) {
            showAlert('error', config.strings.error);
            return;
        }

        // Skip submit for PayPal (uses smart buttons)
        if (paymentMethod === 'Paypal') {
            return;
        }

        isProcessing = true;
        showLoading(true);
        setSubmitLoading(true);

        const formData = getFormData();
        formData.payment_method = paymentMethod;

        fetch(config.restUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': config.restNonce
            },
            body: JSON.stringify(formData)
        })
        .then(response => response.json())
        .then(result => {
            showLoading(false);
            setSubmitLoading(false);
            isProcessing = false;

            if (result.success) {
                // Handle redirect-based payment methods
                if (result.redirect_url) {
                    showAlert('success', config.strings.processing);
                    window.location.href = result.redirect_url;
                } else if (result.payment_type === 'paypal_smart_buttons') {
                    // This shouldn't happen for non-PayPal methods
                    showAlert('success', result.message);
                } else {
                    // Order created, redirect to order page
                    showAlert('success', result.message || 'Order created successfully!');
                    if (result.order_id) {
                        setTimeout(() => {
                            window.location.href = config.cartUrl + '?step=complete&id=' + result.order_id;
                        }, 1000);
                    }
                }
            } else {
                // Handle validation errors
                if (result.errors) {
                    Object.keys(result.errors).forEach(field => {
                        showFieldError(field, result.errors[field]);
                    });
                }
                showAlert('error', result.message || config.strings.error);
            }
        })
        .catch(err => {
            showLoading(false);
            setSubmitLoading(false);
            isProcessing = false;
            showAlert('error', config.strings.error);
            console.error('Checkout error:', err);
        });
    }

    /**
     * Get form data
     */
    function getFormData() {
        return {
            first_name: $('#checkout-first-name').val().trim(),
            last_name: $('#checkout-last-name').val().trim(),
            email: $('#checkout-email').val().trim(),
            privacy_agreed: $('#checkout-privacy').is(':checked')
        };
    }

    /**
     * Get selected payment method
     */
    function getSelectedPaymentMethod() {
        return $('input[name="payment_method"]:checked').val();
    }

    /**
     * Validate entire form
     */
    function validateForm() {
        let isValid = true;
        clearAllErrors();

        // First name
        const firstName = $('#checkout-first-name').val().trim();
        if (!firstName) {
            showFieldError('first_name', config.strings.validationError);
            isValid = false;
        }

        // Email
        const email = $('#checkout-email').val().trim();
        if (!email) {
            showFieldError('email', config.strings.validationError);
            isValid = false;
        } else if (!isValidEmail(email)) {
            showFieldError('email', 'Please enter a valid email address.');
            isValid = false;
        }

        // Privacy checkbox
        if (config.requirePrivacy && !$('#checkout-privacy').is(':checked')) {
            showFieldError('privacy', config.strings.privacyRequired);
            isValid = false;
        }

        return isValid;
    }

    /**
     * Validate single field
     */
    function validateField(e) {
        const $input = $(e.target);
        const name = $input.attr('name');
        const value = $input.val().trim();

        clearFieldError(name);

        if ($input.prop('required') && !value) {
            showFieldError(name, 'This field is required.');
            return false;
        }

        if (name === 'email' && value && !isValidEmail(value)) {
            showFieldError(name, 'Please enter a valid email address.');
            return false;
        }

        return true;
    }

    /**
     * Check if email is valid
     */
    function isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    /**
     * Show field error
     */
    function showFieldError(field, message) {
        const $input = $(`[name="${field}"]`);
        const $error = $(`.wpdmpp-checkout__error[data-field="${field}"]`);

        $input.addClass('has-error');
        $error.text(message).addClass('visible');
    }

    /**
     * Clear field error
     */
    function clearFieldError(field) {
        const $input = $(`[name="${field}"]`);
        const $error = $(`.wpdmpp-checkout__error[data-field="${field}"]`);

        $input.removeClass('has-error');
        $error.text('').removeClass('visible');
    }

    /**
     * Clear all errors
     */
    function clearAllErrors() {
        $('.wpdmpp-checkout__input').removeClass('has-error');
        $('.wpdmpp-checkout__error').text('').removeClass('visible');
        $('#checkout-alerts').empty();
    }

    /**
     * Show alert message
     */
    function showAlert(type, message) {
        const $alerts = $('#checkout-alerts');
        const alertClass = `wpdmpp-checkout__alert wpdmpp-checkout__alert--${type}`;

        const $alert = $(`<div class="${alertClass}">${escapeHtml(message)}</div>`);
        $alerts.empty().append($alert);

        // Scroll to alert
        $('html, body').animate({
            scrollTop: $alerts.offset().top - 100
        }, 300);

        // Auto-hide success messages
        if (type === 'success') {
            setTimeout(() => $alert.fadeOut(), 5000);
        }
    }

    /**
     * Show/hide loading overlay
     */
    function showLoading(show, text) {
        const $loading = $('#checkout-loading');
        if (show) {
            if (text) {
                $loading.find('.wpdmpp-checkout__loading-text').text(text);
            }
            $loading.fadeIn(200);
        } else {
            $loading.fadeOut(200);
        }
    }

    /**
     * Set submit button loading state
     */
    function setSubmitLoading(loading) {
        const $btn = $('#checkout-submit');
        if (loading) {
            $btn.addClass('wpdmpp-checkout__submit--loading').prop('disabled', true);
        } else {
            $btn.removeClass('wpdmpp-checkout__submit--loading').prop('disabled', false);
        }
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Initialize on DOM ready
    $(document).ready(init);

})(jQuery);
