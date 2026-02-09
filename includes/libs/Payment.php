<?php
/**
 * Legacy Payment Class
 *
 * Provides backward compatibility bridge to new PaymentService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Payment\PaymentService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Payment\PaymentService;

if (!defined('ABSPATH')) {
    exit;
}

class Payment
{
    /**
     * Current payment processor
     *
     * @var object|null
     */
    public $Processor;

    /**
     * Gateway name (for fallback when method class not found)
     *
     * @var string
     */
    public $GatewayName = '';

    /**
     * Get the new PaymentService instance
     *
     * @return PaymentService|null
     */
    public static function service(): ?PaymentService
    {
        if (class_exists(PaymentService::class)) {
            return PaymentService::instance();
        }
        return null;
    }

    /**
     * Register payment actions
     */
    public function actions(): void
    {
        add_action('init', [$this, 'webHookListener']);
        add_action('wp_ajax_wpdmpp_payment_intent', [$this, 'payNow']);
    }

    /**
     * Handle webhook requests
     */
    public function webHookListener(): void
    {
        $paymentMethod = wpdm_query_var('wpdmpp_payment', 'txt');
        if (!$paymentMethod) {
            return;
        }

        $service = self::service();
        if ($service) {
            $gateway = $service->getGateway($paymentMethod);
            if ($gateway && method_exists($gateway, 'handleWebhook')) {
                $gateway->handleWebhook();
                return;
            }
        }

        // Fallback to legacy gateway
        $this->initiateProcessor($paymentMethod);
        if ($this->Processor && method_exists($this->Processor, 'Validate')) {
            $this->Processor->Validate();
        }
    }

    /**
     * Get available payment methods
     *
     * @param bool $enabledOnly
     * @return array
     */
    public function getPaymentMethods($enabledOnly = false): array
    {
        $methods = ['Paypal', 'Cash', 'Cheque', 'TestPay'];
        $methods = apply_filters('wpdmpp_payment_methods', $methods);

        if (!$enabledOnly) {
            return $methods;
        }

        $settings = maybe_unserialize(get_option('_wpdmpp_settings', []));
        $enabled = [];

        foreach ($methods as $method) {
            $status = $settings[$method]['enabled'] ?? 0;
            if ($status == 1 || ($status == 2 && current_user_can('manage_options'))) {
                $enabled[] = $method;
            }
        }

        return $enabled;
    }

    /**
     * Initialize payment processor
     *
     * @param string $method
     */
    public function initiateProcessor($method): void
    {
        $class = 'WPDMPP\\Libs\\PaymentMethods\\' . $method;
        if (class_exists($class)) {
            $this->Processor = new $class();
        }
    }

    /**
     * Get payment method instance
     *
     * @param string $className Payment method class name
     * @return object Payment method instance or $this with fallback GatewayName
     */
    public function getMethod($className)
    {
        // Try new PaymentService first
        $service = self::service();
        if ($service) {
            $gateway = $service->getGateway(strtolower($className));
            if ($gateway) {
                // Create a simple object with GatewayName for template compatibility
                $obj = new \stdClass();
                $obj->GatewayName = $gateway->getTitle();
                return $obj;
            }
        }

        // Try legacy payment method class
        $methodClass = '\\WPDMPP\\Libs\\PaymentMethods\\' . $className;
        $this->GatewayName = str_replace("WPDM_", "", $className) . ' [disabled]';

        if (!class_exists($methodClass)) {
            return $this;
        }

        return new $methodClass();
    }

    /**
     * Get gateway logo URL
     *
     * @param string $method
     * @return string
     */
    public function getLogo($method): string
    {
        $service = self::service();
        if ($service) {
            $gateway = $service->getGateway($method);
            if ($gateway && method_exists($gateway, 'getLogo')) {
                return $gateway->getLogo();
            }
        }

        $logos = [
            'Paypal' => WPDMPP_BASE_URL . 'assets/images/paypal-logo.svg',
            'Cash' => WPDMPP_BASE_URL . 'assets/images/cash-logo.svg',
            'Cheque' => WPDMPP_BASE_URL . 'assets/images/cheque-logo.svg',
            'TestPay' => WPDMPP_BASE_URL . 'assets/images/test-logo.svg',
        ];

        return $logos[$method] ?? '';
    }

    /**
     * Process payment
     *
     * @param string $method
     * @param array  $orderData
     * @return array
     */
    public function processPayment($method, $orderData): array
    {
        $service = self::service();
        if ($service) {
            return $service->processPayment($method, $orderData);
        }

        $this->initiateProcessor($method);
        if (!$this->Processor) {
            return ['success' => false, 'message' => 'Payment method not available'];
        }

        if (method_exists($this->Processor, 'processPayment')) {
            return $this->Processor->processPayment($orderData);
        }

        return ['success' => false, 'message' => 'Payment processing not supported'];
    }

    /**
     * Process checkout for an order via new PaymentService
     *
     * @param string $method Payment method name (e.g. 'Paypal', 'Cash')
     * @param array $orderData Order data with keys: order_id, order_title, amount, billing, is_renewal
     * @return array ['success'=>bool, 'redirect'=>string, 'message'=>string]
     */
    public function processCheckout(string $method, array $orderData): array
    {
        $service = self::service();
        if ($service) {
            return $service->processPayment(strtolower($method), $orderData);
        }

        return ['success' => false, 'message' => __('Payment method not available.', 'wpdm-premium-packages')];
    }

    /**
     * Get checkout button HTML (Smart Buttons for PayPal, checkout fields for others)
     *
     * @param string $method Payment method name
     * @param string $orderId Optional order ID (for pay-now context)
     * @return string HTML for checkout button, empty string for default button
     */
    public function getCheckoutButton(string $method, string $orderId = ''): string
    {
        $service = self::service();
        if (!$service) {
            return '';
        }

        $gateway = $service->getGateway(strtolower($method));
        if (!$gateway) {
            return '';
        }

        // PayPal uses Smart Buttons via renderCheckoutButton()
        if (strtolower($method) === 'paypal' && method_exists($gateway, 'renderCheckoutButton')) {
            $amount = 0;
            if ($orderId) {
                $order = new Order($orderId);
                $amount = (float) $order->total;
            }
            $result = $gateway->renderCheckoutButton($orderId, $amount);
            if ($result !== '') {
                return $result;
            }
        }

        // Other gateways: return checkout fields if any
        return $gateway->getCheckoutFields();
    }

    /**
     * Check if billing form is required for a gateway
     *
     * @param string $method Payment method name
     * @return bool
     */
    public function needsBillingForm(string $method): bool
    {
        return get_wpdmpp_option('billing_address') == 1 || wpdmpp_tax_active();
    }

    /**
     * Get custom checkout form HTML for a gateway
     *
     * @param string $method Payment method name
     * @return string HTML for checkout form, empty if none
     */
    public function getGatewayCheckoutForm(string $method): string
    {
        $service = self::service();
        if ($service) {
            $gateway = $service->getGateway(strtolower($method));
            if ($gateway) {
                return $gateway->getCheckoutFields();
            }
        }

        return '';
    }

    /**
     * Handle pay-now AJAX request for existing orders
     *
     * Migrated from CustomActions::payNow()
     *
     * @param array $post_data
     */
    public function payNow($post_data = array()): void
    {
        global $current_user;
        $current_user = wp_get_current_user();
        if (!$post_data || count($post_data) == 0) $post_data = wpdm_sanitize_array($_POST);
        $order = new Order();
        $corder = $order->getOrder(sanitize_text_field($post_data['order_id']));

        wpdmpp_empty_cart();

        \WPDM\__\Session::set('renew_orderid', $corder->order_id);

        $total = $corder->total;
        $method = sanitize_text_field($post_data['payment_method'] ?? $corder->payment_method);

        ob_start();
        $billing_required = $this->needsBillingForm($method);
        $billing = [];
        if (is_user_logged_in()) {
            $billing = maybe_unserialize(get_user_meta(get_current_user_id(), 'user_billing_shipping', true));
            $billing = is_array($billing) && isset($billing['billing']) ? $billing['billing'] : $billing;
            if (!is_array($billing)) $billing = [];
            $billing['email'] = isset($billing['email']) ? $billing['email'] : $current_user->user_email;
        }

        $checkout_page = get_wpdmpp_option('checkout_page_style', '-2col', 'username');
        if ($billing_required) {
            include \WPDM\__\Template::locate("checkout-cart{$checkout_page}/checkout-billing-info.php", dirname(__FILE__) . '/templates' . WPDM()->bsversion . "/", WPDMPP_TPL_FALLBACK);
        } else {
            include \WPDM\__\Template::locate("checkout-cart{$checkout_page}/checkout-name-email.php", dirname(__FILE__) . '/templates' . WPDM()->bsversion . "/", WPDMPP_TPL_FALLBACK);
        }
        $billing_form = ob_get_clean();

        $cb = $this->getCheckoutButton($method, $corder->order_id);
        if ($cb !== '') {
            echo $cb;
            wp_die();
        }

        $result = $this->processCheckout($method, [
            'order_id'    => $corder->order_id,
            'order_title' => "Order# " . $corder->order_id,
            'amount'      => number_format($total, 2, ".", ""),
        ]);

        if (!empty($result['redirect'])) {
            wpdmpp_js_redirect($result['redirect']);
        }

        wp_die();
    }
}
