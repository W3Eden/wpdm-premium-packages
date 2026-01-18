<?php
/**
 * Checkout REST API
 *
 * Provides REST endpoints for modern single-page AJAX checkout:
 * - GET /wpdmpp/v1/checkout - Get checkout data (cart, billing fields, payment methods)
 * - POST /wpdmpp/v1/checkout - Process checkout and create order
 * - POST /wpdmpp/v1/checkout/validate - Validate billing info
 * - GET /wpdmpp/v1/checkout/payment-methods - Get available payment methods
 * - POST /wpdmpp/v1/checkout/paypal/create-order - Create PayPal order
 * - POST /wpdmpp/v1/checkout/paypal/capture - Capture PayPal payment
 *
 * @package WPDMPP
 * @since 6.3.0
 */

namespace WPDMPP\Libs;

if (!defined('ABSPATH')) {
    exit;
}

class CheckoutAPI {

    /**
     * API namespace
     */
    const API_NAMESPACE = 'wpdmpp/v1';

    /**
     * Initialize the REST API
     */
    public static function init() {
        add_action('rest_api_init', [self::class, 'registerRoutes']);
    }

    /**
     * Register REST API routes
     */
    public static function registerRoutes() {
        // Get checkout data (cart summary, billing fields, payment methods)
        register_rest_route(self::API_NAMESPACE, '/checkout', [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [self::class, 'getCheckoutData'],
            'permission_callback' => '__return_true',
        ]);

        // Process checkout
        register_rest_route(self::API_NAMESPACE, '/checkout', [
            'methods' => \WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'processCheckout'],
            'permission_callback' => '__return_true',
            'args' => self::getCheckoutArgs(),
        ]);

        // Validate billing info
        register_rest_route(self::API_NAMESPACE, '/checkout/validate', [
            'methods' => \WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'validateBilling'],
            'permission_callback' => '__return_true',
            'args' => self::getBillingArgs(),
        ]);

        // Get payment methods
        register_rest_route(self::API_NAMESPACE, '/checkout/payment-methods', [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [self::class, 'getPaymentMethods'],
            'permission_callback' => '__return_true',
        ]);

        // PayPal Smart Buttons - Create order
        register_rest_route(self::API_NAMESPACE, '/checkout/paypal/create-order', [
            'methods' => \WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'paypalCreateOrder'],
            'permission_callback' => '__return_true',
            'args' => self::getBillingArgs(),
        ]);

        // PayPal Smart Buttons - Capture payment
        register_rest_route(self::API_NAMESPACE, '/checkout/paypal/capture', [
            'methods' => \WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'paypalCapturePayment'],
            'permission_callback' => '__return_true',
            'args' => [
                'paypal_order_id' => [
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'order_id' => [
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint',
                ],
            ],
        ]);

        // Get order status (for polling after payment)
        register_rest_route(self::API_NAMESPACE, '/checkout/order/(?P<id>\d+)', [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [self::class, 'getOrderStatus'],
            'permission_callback' => '__return_true',
            'args' => [
                'id' => [
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint',
                ],
            ],
        ]);
    }

    /**
     * Get checkout validation arguments
     */
    private static function getCheckoutArgs() {
        return array_merge(self::getBillingArgs(), [
            'payment_method' => [
                'required' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'privacy_agreed' => [
                'type' => 'boolean',
                'default' => false,
            ],
        ]);
    }

    /**
     * Get billing field arguments
     */
    private static function getBillingArgs() {
        return [
            'first_name' => [
                'required' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'last_name' => [
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'email' => [
                'required' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_email',
                'validate_callback' => function($value) {
                    return is_email($value) ? true : new \WP_Error('invalid_email', __('Please enter a valid email address.', 'wpdm-premium-packages'));
                },
            ],
        ];
    }

    /**
     * Get checkout data
     *
     * @return \WP_REST_Response
     */
    public static function getCheckoutData() {
        $cart_items = \wpdmpp_get_cart_data();

        // Check if cart is empty
        if (empty($cart_items)) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Your cart is empty.', 'wpdm-premium-packages'),
                'redirect' => \wpdmpp_cart_page(),
            ], 400);
        }

        // Get current user data if logged in
        $current_user = wp_get_current_user();
        $user_data = null;

        if ($current_user->ID > 0) {
            $user_data = [
                'id' => $current_user->ID,
                'email' => $current_user->user_email,
                'first_name' => $current_user->first_name ?: '',
                'last_name' => $current_user->last_name ?: '',
                'display_name' => $current_user->display_name,
            ];
        }

        // Get payment methods
        $payment_methods = self::formatPaymentMethods();

        // Get cart summary
        $cart_summary = self::getCartSummary($cart_items);

        // Get settings
        $settings = maybe_unserialize(get_option('_wpdmpp_settings', []));
        $require_privacy = isset($settings['checkout_privacy']) && $settings['checkout_privacy'];

        return new \WP_REST_Response([
            'success' => true,
            'data' => [
                'cart' => $cart_summary,
                'user' => $user_data,
                'is_logged_in' => $current_user->ID > 0,
                'payment_methods' => $payment_methods,
                'billing_fields' => self::getBillingFields($user_data),
                'require_privacy' => $require_privacy,
                'privacy_url' => get_privacy_policy_url(),
                'terms_url' => get_option('wpdmpp_terms_page') ? get_permalink(get_option('wpdmpp_terms_page')) : '',
                'currency' => [
                    'code' => \wpdmpp_currency_code(),
                    'symbol' => \wpdmpp_currency_sign(),
                    'position' => \wpdmpp_currency_sign_position(),
                ],
            ],
        ], 200);
    }

    /**
     * Get billing fields configuration
     *
     * @param array|null $user_data
     * @return array
     */
    private static function getBillingFields($user_data = null) {
        return [
            [
                'id' => 'first_name',
                'label' => __('First Name', 'wpdm-premium-packages'),
                'type' => 'text',
                'required' => true,
                'value' => $user_data['first_name'] ?? '',
                'autocomplete' => 'given-name',
            ],
            [
                'id' => 'last_name',
                'label' => __('Last Name', 'wpdm-premium-packages'),
                'type' => 'text',
                'required' => false,
                'value' => $user_data['last_name'] ?? '',
                'autocomplete' => 'family-name',
            ],
            [
                'id' => 'email',
                'label' => __('Email Address', 'wpdm-premium-packages'),
                'type' => 'email',
                'required' => true,
                'value' => $user_data['email'] ?? '',
                'autocomplete' => 'email',
            ],
        ];
    }

    /**
     * Get cart summary
     *
     * @param array $cart_items
     * @return array
     */
    private static function getCartSummary($cart_items) {
        $items = [];
        $coupon = \wpdmpp_get_cart_coupon();

        foreach ($cart_items as $pid => $item) {
            if (!$pid || get_post_type($pid) !== 'wpdmpro') {
                continue;
            }

            $post = get_post($pid);
            if (!$post) {
                continue;
            }

            $quantity = isset($item['quantity']) ? (int) $item['quantity'] : 1;
            $price = isset($item['price']) ? (float) $item['price'] : 0;
            $prices = isset($item['prices']) ? (float) $item['prices'] : 0;
            $unit_price = $price + $prices;

            // Get thumbnail
            $thumbnail_id = get_post_thumbnail_id($pid);
            $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'thumbnail') : '';

            if (!$thumbnail_url) {
                $icon = get_post_meta($pid, '__wpdm_icon', true);
                $thumbnail_url = $icon ?: '';
            }

            $items[] = [
                'id' => $pid,
                'name' => $post->post_title,
                'thumbnail' => $thumbnail_url,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'line_total' => $unit_price * $quantity,
                'unit_price_formatted' => \wpdmpp_price_format($unit_price),
                'line_total_formatted' => \wpdmpp_price_format($unit_price * $quantity),
                'license' => isset($item['license']) ? $item['license'] : '',
                'variation' => isset($item['variation']) ? $item['variation'] : [],
            ];
        }

        return [
            'items' => $items,
            'item_count' => count($items),
            'subtotal' => (float) \wpdmpp_get_cart_subtotal(),
            'discount' => (float) \wpdmpp_get_cart_discount(),
            'total' => (float) \wpdmpp_get_cart_total(),
            'subtotal_formatted' => \wpdmpp_price_format(\wpdmpp_get_cart_subtotal()),
            'discount_formatted' => \wpdmpp_price_format(\wpdmpp_get_cart_discount()),
            'total_formatted' => \wpdmpp_price_format(\wpdmpp_get_cart_total()),
            'coupon' => $coupon ? [
                'code' => $coupon['code'] ?? '',
                'discount' => (float) ($coupon['discount'] ?? 0),
            ] : null,
        ];
    }

    /**
     * Format payment methods for API response
     *
     * @return array
     */
    private static function formatPaymentMethods() {
        $payment = new Payment();
        $methods = $payment->getPaymentMethods(true);
        $settings = maybe_unserialize(get_option('_wpdmpp_settings', []));
        $formatted = [];

        foreach ($methods as $method_id) {
            $method_class = 'WPDMPP\\Libs\\PaymentMethods\\' . $method_id;

            if (!class_exists($method_class)) {
                continue;
            }

            $instance = new $method_class();
            $method_title = isset($settings[$method_id]['title']) && $settings[$method_id]['title']
                ? $settings[$method_id]['title']
                : $instance->GatewayName;

            $method_data = [
                'id' => $method_id,
                'name' => $method_title,
                'description' => $instance->GatewayDescription ?? '',
                'logo' => $payment->getLogo($method_id),
                'supports' => [
                    'smart_buttons' => method_exists($instance, 'supportsSmartButtons') && $instance->supportsSmartButtons(),
                    'redirect' => method_exists($instance, 'requiresRedirect') && $instance->requiresRedirect(),
                    'inline' => method_exists($instance, 'supportsInline') && $instance->supportsInline(),
                ],
            ];

            // Add PayPal-specific data
            if ($method_id === 'Paypal' && class_exists('WPDMPP\\Libs\\PaymentMethods\\Paypal')) {
                $paypal = new \WPDMPP\Libs\PaymentMethods\Paypal();
                $method_data['client_id'] = $paypal->ClientID;
                $method_data['mode'] = $paypal->PayPalMode;
                $method_data['currency'] = \wpdmpp_currency_code();
            }

            $formatted[] = $method_data;
        }

        return $formatted;
    }

    /**
     * Get payment methods
     *
     * @return \WP_REST_Response
     */
    public static function getPaymentMethods() {
        return new \WP_REST_Response([
            'success' => true,
            'data' => self::formatPaymentMethods(),
        ], 200);
    }

    /**
     * Validate billing info
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function validateBilling(\WP_REST_Request $request) {
        $errors = [];

        // Validate first name
        $first_name = $request->get_param('first_name');
        if (empty($first_name)) {
            $errors['first_name'] = __('First name is required.', 'wpdm-premium-packages');
        }

        // Validate email
        $email = $request->get_param('email');
        if (empty($email)) {
            $errors['email'] = __('Email is required.', 'wpdm-premium-packages');
        } elseif (!is_email($email)) {
            $errors['email'] = __('Please enter a valid email address.', 'wpdm-premium-packages');
        }

        if (!empty($errors)) {
            return new \WP_REST_Response([
                'success' => false,
                'errors' => $errors,
            ], 400);
        }

        return new \WP_REST_Response([
            'success' => true,
            'message' => __('Billing info is valid.', 'wpdm-premium-packages'),
        ], 200);
    }

    /**
     * Process checkout
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function processCheckout(\WP_REST_Request $request) {
        // Log checkout attempt
        Logger::payment('Checkout', 'Checkout initiated', [
            'payment_method' => $request->get_param('payment_method'),
            'user_id' => get_current_user_id(),
        ]);

        // Check cart
        $cart_items = \wpdmpp_get_cart_data();
        if (empty($cart_items)) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Your cart is empty.', 'wpdm-premium-packages'),
            ], 400);
        }

        // Validate billing
        $validation = self::validateBillingData($request);
        if (is_wp_error($validation)) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => $validation->get_error_message(),
                'errors' => $validation->get_error_data(),
            ], 400);
        }

        // Check privacy agreement if required
        $settings = maybe_unserialize(get_option('_wpdmpp_settings', []));
        if (!empty($settings['checkout_privacy']) && !$request->get_param('privacy_agreed')) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Please agree to the privacy policy.', 'wpdm-premium-packages'),
            ], 400);
        }

        // Get or create user ID (guest = 0)
        $user_id = get_current_user_id();

        // Prepare billing info - set in $_REQUEST for Order::open() to read via wpdm_query_var()
        $_REQUEST['billing'] = [
            'first_name' => $request->get_param('first_name'),
            'last_name' => $request->get_param('last_name') ?: '',
            'order_email' => $request->get_param('email'),
        ];
        $_REQUEST['method'] = $request->get_param('payment_method');

        // Create order using the existing open() method which reads from cart session
        $order = new Order();
        $order_id = $order->open();

        if (!$order_id) {
            Logger::error('Checkout failed: Order creation failed', [
                'user_id' => $user_id,
                'payment_method' => $request->get_param('payment_method'),
                'cart_total' => \wpdmpp_get_cart_total(),
            ]);
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Failed to create order. Please try again.', 'wpdm-premium-packages'),
            ], 500);
        }

        Logger::order($order_id, 'Order created via checkout API', [
            'payment_method' => $request->get_param('payment_method'),
            'total' => \wpdmpp_get_cart_total(),
        ]);

        // Handle payment method
        $payment_method = $request->get_param('payment_method');
        $order_total = \wpdmpp_get_cart_total();
        $response_data = [
            'success' => true,
            'order_id' => $order_id,
            'total' => $order_total,
            'total_formatted' => \wpdmpp_price_format($order_total),
        ];

        // For PayPal, return order ID for smart buttons
        if ($payment_method === 'Paypal') {
            $response_data['payment_type'] = 'paypal_smart_buttons';
            $response_data['message'] = __('Order created. Please complete payment.', 'wpdm-premium-packages');
        } else {
            // For other payment methods, initiate redirect
            $payment = new Payment();
            $payment->initiateProcessor($payment_method);

            if (method_exists($payment->Processor, 'getPaymentURL')) {
                $response_data['redirect_url'] = $payment->Processor->getPaymentURL($order_id);
                $response_data['payment_type'] = 'redirect';
            }
        }

        return new \WP_REST_Response($response_data, 200);
    }

    /**
     * Validate billing data
     *
     * @param \WP_REST_Request $request
     * @return true|\WP_Error
     */
    private static function validateBillingData(\WP_REST_Request $request) {
        $errors = [];

        $first_name = $request->get_param('first_name');
        if (empty($first_name)) {
            $errors['first_name'] = __('First name is required.', 'wpdm-premium-packages');
        }

        $email = $request->get_param('email');
        if (empty($email)) {
            $errors['email'] = __('Email is required.', 'wpdm-premium-packages');
        } elseif (!is_email($email)) {
            $errors['email'] = __('Please enter a valid email address.', 'wpdm-premium-packages');
        }

        if (!empty($errors)) {
            return new \WP_Error('validation_failed', __('Please fix the errors below.', 'wpdm-premium-packages'), $errors);
        }

        return true;
    }

    /**
     * PayPal: Create order for smart buttons
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function paypalCreateOrder(\WP_REST_Request $request) {
        // Validate billing first
        $validation = self::validateBillingData($request);
        if (is_wp_error($validation)) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => $validation->get_error_message(),
                'errors' => $validation->get_error_data(),
            ], 400);
        }

        // Check cart
        $cart_items = \wpdmpp_get_cart_data();
        if (empty($cart_items)) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Your cart is empty.', 'wpdm-premium-packages'),
            ], 400);
        }

        // Prepare billing info - set in $_REQUEST for Order::open() to read via wpdm_query_var()
        $_REQUEST['billing'] = [
            'first_name' => $request->get_param('first_name'),
            'last_name' => $request->get_param('last_name') ?: '',
            'order_email' => $request->get_param('email'),
        ];
        $_REQUEST['method'] = 'Paypal';

        // Create local order using the existing open() method
        $order = new Order();
        $order_id = $order->open();

        if (!$order_id) {
            Logger::error('PayPal: Failed to create local order', [
                'user_id' => get_current_user_id(),
                'cart_total' => \wpdmpp_get_cart_total(),
            ]);
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Failed to create order.', 'wpdm-premium-packages'),
            ], 500);
        }

        $order_total = \wpdmpp_get_cart_total();

        Logger::payment('PayPal', 'Creating PayPal order for smart buttons', [
            'order_id' => $order_id,
            'total' => $order_total,
        ]);

        // Create PayPal order
        if (!class_exists('WPDMPP\\Libs\\PaymentMethods\\Paypal')) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('PayPal is not available.', 'wpdm-premium-packages'),
            ], 500);
        }

        $paypal = new \WPDMPP\Libs\PaymentMethods\Paypal();

        try {
            $paypal_order = $paypal->createPayPalOrder($order_id, $order_total);

            if (isset($paypal_order['id'])) {
                // Store PayPal order ID in local order meta
                Order::updateMeta($order_id, 'paypal_order_id', $paypal_order['id']);

                Logger::payment('PayPal', 'PayPal order created', [
                    'order_id' => $order_id,
                    'paypal_order_id' => $paypal_order['id'],
                ]);

                return new \WP_REST_Response([
                    'success' => true,
                    'order_id' => $order_id,
                    'paypal_order_id' => $paypal_order['id'],
                ], 200);
            }

            Logger::error('PayPal: Invalid response when creating order', $paypal_order);
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Failed to create PayPal order.', 'wpdm-premium-packages'),
            ], 500);

        } catch (\Exception $e) {
            Logger::exception($e, ['order_id' => $order_id]);
            return new \WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * PayPal: Capture payment after approval
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function paypalCapturePayment(\WP_REST_Request $request) {
        $paypal_order_id = $request->get_param('paypal_order_id');
        $order_id = $request->get_param('order_id');

        Logger::payment('PayPal', 'Capturing payment', [
            'order_id' => $order_id,
            'paypal_order_id' => $paypal_order_id,
        ]);

        // Verify order exists
        $order = new Order();
        $order_data = $order->getOrder($order_id);

        if (!$order_data) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Order not found.', 'wpdm-premium-packages'),
            ], 404);
        }

        // Verify PayPal order ID matches
        $stored_paypal_id = Order::getMeta($order_id, 'paypal_order_id');
        if ($stored_paypal_id !== $paypal_order_id) {
            Logger::warning('PayPal: Order ID mismatch', [
                'order_id' => $order_id,
                'expected' => $stored_paypal_id,
                'received' => $paypal_order_id,
            ]);
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Invalid PayPal order.', 'wpdm-premium-packages'),
            ], 400);
        }

        // Capture payment
        if (!class_exists('WPDMPP\\Libs\\PaymentMethods\\Paypal')) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('PayPal is not available.', 'wpdm-premium-packages'),
            ], 500);
        }

        $paypal = new \WPDMPP\Libs\PaymentMethods\Paypal();

        try {
            $capture_result = $paypal->capturePayPalOrder($paypal_order_id);

            if (isset($capture_result['status']) && $capture_result['status'] === 'COMPLETED') {
                // Get capture details
                $capture_id = '';
                if (isset($capture_result['purchase_units'][0]['payments']['captures'][0]['id'])) {
                    $capture_id = $capture_result['purchase_units'][0]['payments']['captures'][0]['id'];
                }

                // Complete the order
                $order->complete_order($order_id, $capture_id);

                // Clear the cart
                WPDMPP()->cart->clear();

                Logger::payment('PayPal', 'Payment captured successfully', [
                    'order_id' => $order_id,
                    'paypal_order_id' => $paypal_order_id,
                    'capture_id' => $capture_id,
                ]);

                // Get success page URL
                $success_url = \wpdmpp_orders_page('id=' . $order_id);

                return new \WP_REST_Response([
                    'success' => true,
                    'message' => __('Payment completed successfully!', 'wpdm-premium-packages'),
                    'order_id' => $order_id,
                    'transaction_id' => $capture_id,
                    'redirect_url' => $success_url,
                ], 200);
            }

            Logger::warning('PayPal: Capture status not COMPLETED', $capture_result);
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Payment could not be completed. Please try again.', 'wpdm-premium-packages'),
                'status' => $capture_result['status'] ?? 'UNKNOWN',
            ], 400);

        } catch (\Exception $e) {
            Logger::exception($e, [
                'order_id' => $order_id,
                'paypal_order_id' => $paypal_order_id,
            ]);
            return new \WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get order status
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function getOrderStatus(\WP_REST_Request $request) {
        $order_id = $request->get_param('id');

        $order = new Order();
        $order_data = $order->getOrder($order_id);

        if (!$order_data) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __('Order not found.', 'wpdm-premium-packages'),
            ], 404);
        }

        // Security check: only allow viewing own order or admin
        $current_user_id = get_current_user_id();
        if ($order_data->uid != $current_user_id && !current_user_can('manage_options')) {
            // For guest orders, check session
            $session_order_id = \WPDM\__\Session::get('wpdmpp_last_order_id');
            if ($session_order_id != $order_id) {
                return new \WP_REST_Response([
                    'success' => false,
                    'message' => __('Access denied.', 'wpdm-premium-packages'),
                ], 403);
            }
        }

        return new \WP_REST_Response([
            'success' => true,
            'data' => [
                'order_id' => $order_id,
                'order_status' => $order_data->order_status,
                'payment_status' => $order_data->payment_status,
                'total' => (float) $order_data->total,
                'total_formatted' => \wpdmpp_price_format($order_data->total),
                'is_completed' => $order_data->order_status === 'Completed' && $order_data->payment_status === 'Completed',
                'success_url' => \wpdmpp_orders_page('id=' . $order_id),
            ],
        ], 200);
    }

    /**
     * Get client IP address
     *
     * @return string
     */
    private static function getClientIP() {
        $ip = '';

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = sanitize_text_field($_SERVER['HTTP_CLIENT_IP']);
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = sanitize_text_field($_SERVER['HTTP_X_FORWARDED_FOR']);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = sanitize_text_field($_SERVER['REMOTE_ADDR']);
        }

        // Handle multiple IPs (take first one)
        if (strpos($ip, ',') !== false) {
            $ips = explode(',', $ip);
            $ip = trim($ips[0]);
        }

        return $ip;
    }
}

// Initialize the API
CheckoutAPI::init();
