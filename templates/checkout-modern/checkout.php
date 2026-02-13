<?php
/**
 * Modern Single-Page AJAX Checkout Template
 *
 * A streamlined, single-page checkout experience with:
 * - AJAX-powered cart updates
 * - PayPal Smart Buttons integration
 * - Guest checkout (name + email only)
 * - Modern, responsive design
 *
 * This template can be overridden by copying it to:
 * yourtheme/download-manager/checkout-modern/checkout.php
 *
 * @package WPDMPP
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get cart data
$cart_items = wpdmpp_get_cart_data();
if (empty($cart_items)) {
    include wpdm_tpl_path('checkout-cart/cart-empty.php', WPDMPP_TPL_DIR, WPDMPP_TPL_FALLBACK);
    return;
}

// Get current user data
$current_user = wp_get_current_user();
$is_logged_in = is_user_logged_in();

// Get user billing info
$billing = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
];

if ($is_logged_in) {
    $saved_billing = maybe_unserialize(get_user_meta($current_user->ID, 'user_billing_shipping', true));
    $saved_billing = is_array($saved_billing) && isset($saved_billing['billing']) ? $saved_billing['billing'] : [];

    $billing['first_name'] = !empty($saved_billing['first_name']) ? $saved_billing['first_name'] : $current_user->first_name;
    $billing['last_name'] = !empty($saved_billing['last_name']) ? $saved_billing['last_name'] : $current_user->last_name;
    $billing['email'] = !empty($saved_billing['order_email']) ? $saved_billing['order_email'] : $current_user->user_email;

    // Fallback to display name if no first name
    if (empty($billing['first_name'])) {
        $billing['first_name'] = $current_user->display_name;
    }
}

// Get payment methods
$paymentService = \WPDMPP\Payment\PaymentService::instance();
$payment_methods = $paymentService->getPaymentMethodNames(true);
$settings = maybe_unserialize(get_option('_wpdmpp_settings', []));

// Check for PayPal
$has_paypal = in_array('Paypal', $payment_methods);
$paypal_client_id = '';
$paypal_mode = 'production';
if ($has_paypal) {
    $paypal_mode = get_wpdmpp_option('Paypal/Paypal_mode', 'production');
    $paypal_client_id = ($paypal_mode === 'sandbox')
        ? get_wpdmpp_option('Paypal/client_id_sandbox')
        : get_wpdmpp_option('Paypal/client_id');
}

// Privacy settings
$require_privacy = get_option('__wpdm_checkout_privacy', 0) == 1;
$privacy_label = get_option('__wpdm_checkout_privacy_label', __('I agree to the privacy policy', 'wpdm-premium-packages'));

// Currency
$currency = wpdmpp_currency_sign();
$currency_code = wpdmpp_currency_code();

// Cart totals
$subtotal = wpdmpp_get_cart_subtotal();
$discount = wpdmpp_get_cart_discount();
$total = wpdmpp_get_cart_total();

// Enqueue checkout assets (with cache buster for development)
$asset_version = WPDMPP_VERSION . '.2';
wp_enqueue_style('wpdmpp-checkout-modern', WPDMPP_BASE_URL . 'assets/css/checkout-modern.css', [], $asset_version);
wp_enqueue_script('wpdmpp-checkout-modern', WPDMPP_BASE_URL . 'assets/js/checkout-modern.js', ['jquery'], $asset_version, true);

// Localize script
wp_localize_script('wpdmpp-checkout-modern', 'wpdmppCheckout', [
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'restUrl' => rest_url('wpdmpp/v1/checkout'),
    'restNonce' => wp_create_nonce('wp_rest'),
    'cartUrl' => wpdmpp_cart_page(),
    'currency' => $currency,
    'currencyCode' => $currency_code,
    'hasPayPal' => $has_paypal,
    'paypalClientId' => $paypal_client_id,
    'paypalMode' => $paypal_mode,
    'requirePrivacy' => $require_privacy,
    'strings' => [
        'processing' => __('Processing...', 'wpdm-premium-packages'),
        'pleaseWait' => __('Please wait...', 'wpdm-premium-packages'),
        'error' => __('An error occurred. Please try again.', 'wpdm-premium-packages'),
        'paypalError' => __('PayPal payment could not be completed.', 'wpdm-premium-packages'),
        'validationError' => __('Please fill in all required fields.', 'wpdm-premium-packages'),
        'privacyRequired' => __('Please agree to the privacy policy.', 'wpdm-premium-packages'),
    ],
]);
?>
<div class="wpdmpp-checkout" id="wpdmpp-checkout">
    <!-- Header -->
    <div class="wpdmpp-checkout__header">
        <h2 class="wpdmpp-checkout__title">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
            </svg>
            <?php _e('Checkout', 'wpdm-premium-packages'); ?>
        </h2>
        <a href="<?php echo esc_url(wpdmpp_cart_page()); ?>" class="wpdmpp-checkout__back">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            <?php _e('Back to Cart', 'wpdm-premium-packages'); ?>
        </a>
    </div>

    <div class="wpdmpp-checkout__content">
        <!-- Left Column: Billing + Payment -->
        <div class="wpdmpp-checkout__main">
            <!-- Billing Section -->
            <div class="wpdmpp-checkout__section" id="billing-section">
                <div class="wpdmpp-checkout__section-header">
                    <span class="wpdmpp-checkout__section-number">1</span>
                    <h3 class="wpdmpp-checkout__section-title"><?php _e('Your Information', 'wpdm-premium-packages'); ?></h3>
                </div>
                <div class="wpdmpp-checkout__section-body">
                    <div class="wpdmpp-checkout__field-row">
                        <div class="wpdmpp-checkout__field">
                            <label for="checkout-first-name" class="wpdmpp-checkout__label">
                                <?php _e('First Name', 'wpdm-premium-packages'); ?> <span class="required">*</span>
                            </label>
                            <input type="text"
                                   id="checkout-first-name"
                                   name="first_name"
                                   class="wpdmpp-checkout__input"
                                   value="<?php echo esc_attr($billing['first_name']); ?>"
                                   required
                                   autocomplete="given-name">
                            <span class="wpdmpp-checkout__error" data-field="first_name"></span>
                        </div>
                        <div class="wpdmpp-checkout__field">
                            <label for="checkout-last-name" class="wpdmpp-checkout__label">
                                <?php _e('Last Name', 'wpdm-premium-packages'); ?>
                            </label>
                            <input type="text"
                                   id="checkout-last-name"
                                   name="last_name"
                                   class="wpdmpp-checkout__input"
                                   value="<?php echo esc_attr($billing['last_name']); ?>"
                                   autocomplete="family-name">
                        </div>
                    </div>
                    <div class="wpdmpp-checkout__field">
                        <label for="checkout-email" class="wpdmpp-checkout__label">
                            <?php _e('Email Address', 'wpdm-premium-packages'); ?> <span class="required">*</span>
                        </label>
                        <input type="email"
                               id="checkout-email"
                               name="email"
                               class="wpdmpp-checkout__input"
                               value="<?php echo esc_attr($billing['email']); ?>"
                               required
                               autocomplete="email">
                        <span class="wpdmpp-checkout__error" data-field="email"></span>
                        <p class="wpdmpp-checkout__hint"><?php _e('Order confirmation will be sent to this email.', 'wpdm-premium-packages'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Payment Section -->
            <div class="wpdmpp-checkout__section" id="payment-section">
                <div class="wpdmpp-checkout__section-header">
                    <span class="wpdmpp-checkout__section-number">2</span>
                    <h3 class="wpdmpp-checkout__section-title"><?php _e('Payment Method', 'wpdm-premium-packages'); ?></h3>
                </div>
                <div class="wpdmpp-checkout__section-body">
                    <?php if (empty($payment_methods)): ?>
                        <div class="wpdmpp-checkout__alert wpdmpp-checkout__alert--warning">
                            <?php _e('No payment methods available.', 'wpdm-premium-packages'); ?>
                        </div>
                    <?php else: ?>
                        <div class="wpdmpp-checkout__payment-methods">
                            <?php foreach ($payment_methods as $index => $method_id):
                                $gateway = $paymentService->getGateway(strtolower($method_id));
                                if (!$gateway) continue;

                                $method_title = isset($settings[$method_id]['title']) && $settings[$method_id]['title']
                                    ? $settings[$method_id]['title']
                                    : $gateway->getTitle();
                                $method_logo = $gateway->getIcon();
                                $is_paypal = $method_id === 'Paypal';
                            ?>
                            <label class="wpdmpp-checkout__payment-method <?php echo $index === 0 ? 'wpdmpp-checkout__payment-method--selected' : ''; ?>" data-method="<?php echo esc_attr($method_id); ?>">
                                <input type="radio"
                                       name="payment_method"
                                       value="<?php echo esc_attr($method_id); ?>"
                                       <?php checked($index, 0); ?>
                                       class="wpdmpp-checkout__payment-radio">
                                <div class="wpdmpp-checkout__payment-content">
                                    <img src="<?php echo esc_url($method_logo); ?>" alt="<?php echo esc_attr($method_title); ?>" class="wpdmpp-checkout__payment-logo">
                                    <span class="wpdmpp-checkout__payment-name"><?php echo esc_html($method_title); ?></span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="wpdmpp-checkout__payment-check">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($has_paypal && $paypal_client_id): ?>
                        <!-- PayPal Smart Buttons Container -->
                        <div id="wpdmpp-paypal-buttons" class="wpdmpp-checkout__paypal-buttons" style="display: none;">
                            <div id="paypal-button-container"></div>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($require_privacy): ?>
            <!-- Privacy Agreement -->
            <div class="wpdmpp-checkout__privacy">
                <label class="wpdmpp-checkout__privacy-label">
                    <input type="checkbox" name="privacy_agreed" id="checkout-privacy" value="1" class="wpdmpp-checkout__checkbox">
                    <span><?php echo esc_html($privacy_label); ?></span>
                </label>
                <?php if ($privacy_page = get_option('wp_page_for_privacy_policy')): ?>
                <a href="<?php echo esc_url(get_permalink($privacy_page)); ?>" target="_blank" class="wpdmpp-checkout__privacy-link">
                    <?php _e('Read Privacy Policy', 'wpdm-premium-packages'); ?>
                </a>
                <?php endif; ?>
                <span class="wpdmpp-checkout__error" data-field="privacy"></span>
            </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="wpdmpp-checkout__actions" id="checkout-actions">
                <button type="button" id="checkout-submit" class="wpdmpp-checkout__submit" <?php echo empty($payment_methods) ? 'disabled' : ''; ?>>
                    <span class="wpdmpp-checkout__submit-text">
                        <?php echo esc_html(get_wpdmpp_option('cobtn_label', __('Complete Purchase', 'wpdm-premium-packages'))); ?>
                    </span>
                    <span class="wpdmpp-checkout__submit-price"><?php echo esc_html($currency . number_format($total, 2)); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="wpdmpp-checkout__submit-icon">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </button>
            </div>

            <!-- Alerts -->
            <div id="checkout-alerts"></div>
        </div>

        <!-- Right Column: Order Summary -->
        <div class="wpdmpp-checkout__sidebar">
            <div class="wpdmpp-checkout__summary">
                <h3 class="wpdmpp-checkout__summary-title">
                    <?php _e('Order Summary', 'wpdm-premium-packages'); ?>
                </h3>

                <!-- Items -->
                <div class="wpdmpp-checkout__items">
                    <?php foreach ($cart_items as $pid => $item):
                        if (!$pid || get_post_type($pid) !== 'wpdmpro') continue;
                        $post = get_post($pid);
                        if (!$post) continue;

                        $quantity = isset($item['quantity']) ? (int) $item['quantity'] : 1;
                        $price = isset($item['price']) ? (float) $item['price'] : 0;
                        $prices = isset($item['prices']) ? (float) $item['prices'] : 0;
                        $unit_price = $price + $prices;
                        $line_total = $unit_price * $quantity;

                        // Get thumbnail
                        $thumbnail_url = get_the_post_thumbnail_url($pid, 'thumbnail');
                        if (!$thumbnail_url) {
                            $icon = get_post_meta($pid, '__wpdm_icon', true);
                            $thumbnail_url = $icon ?: '';
                        }
                    ?>
                    <div class="wpdmpp-checkout__item">
                        <?php if ($thumbnail_url): ?>
                        <img src="<?php echo esc_url($thumbnail_url); ?>" alt="" class="wpdmpp-checkout__item-image">
                        <?php else: ?>
                        <div class="wpdmpp-checkout__item-placeholder">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                            </svg>
                        </div>
                        <?php endif; ?>
                        <div class="wpdmpp-checkout__item-info">
                            <span class="wpdmpp-checkout__item-name"><?php echo esc_html($post->post_title); ?></span>
                            <?php if ($quantity > 1): ?>
                            <span class="wpdmpp-checkout__item-qty"><?php printf(__('Qty: %d', 'wpdm-premium-packages'), $quantity); ?></span>
                            <?php endif; ?>
                            <?php
                            $license_label = '';
                            if (!empty($item['license'])) {
                                $license = maybe_unserialize($item['license']);
                                if (is_array($license) && isset($license['info']['name'])) {
                                    $license_label = $license['info']['name'];
                                } elseif (is_array($license) && isset($license['id'])) {
                                    $license_label = ucfirst($license['id']);
                                } elseif (is_string($license) && !is_serialized($license)) {
                                    $license_label = ucfirst($license);
                                }
                            }
                            if ($license_label): ?>
                            <span class="wpdmpp-checkout__item-license"><?php echo esc_html($license_label); ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="wpdmpp-checkout__item-price"><?php echo esc_html($currency . number_format($line_total, 2)); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Totals -->
                <div class="wpdmpp-checkout__totals">
                    <div class="wpdmpp-checkout__total-row">
                        <span><?php _e('Subtotal', 'wpdm-premium-packages'); ?></span>
                        <span id="checkout-subtotal"><?php echo esc_html($currency . number_format($subtotal, 2)); ?></span>
                    </div>
                    <?php if ($discount > 0): ?>
                    <div class="wpdmpp-checkout__total-row wpdmpp-checkout__total-row--discount">
                        <span><?php _e('Discount', 'wpdm-premium-packages'); ?></span>
                        <span id="checkout-discount">-<?php echo esc_html($currency . number_format($discount, 2)); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="wpdmpp-checkout__total-row wpdmpp-checkout__total-row--total">
                        <span><?php _e('Total', 'wpdm-premium-packages'); ?></span>
                        <span id="checkout-total"><?php echo esc_html($currency . number_format($total, 2)); ?></span>
                    </div>
                </div>

                <!-- Security Badge -->
                <div class="wpdmpp-checkout__security">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                    <span><?php _e('Secure checkout. Your data is protected.', 'wpdm-premium-packages'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="wpdmpp-checkout__loading" id="checkout-loading" style="display: none;">
        <div class="wpdmpp-checkout__loading-spinner"></div>
        <span class="wpdmpp-checkout__loading-text"><?php _e('Processing...', 'wpdm-premium-packages'); ?></span>
    </div>
</div>
