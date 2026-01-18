<?php
/**
 * PayPal Payment Gateway
 *
 * Modern PayPal gateway implementation with Smart Buttons support.
 *
 * @package WPDMPP\Payment\Gateways
 * @since 7.0.0
 */

namespace WPDMPP\Payment\Gateways;

use WPDMPP\Payment\AbstractGateway;
use WPDMPP\Libs\Order;
use WPDM\__\Session;

defined('ABSPATH') || exit;

class PayPalGateway extends AbstractGateway {

    /**
     * Gateway ID
     *
     * @var string
     */
    protected string $id = 'paypal';

    /**
     * Gateway title
     *
     * @var string
     */
    protected string $title = 'PayPal';

    /**
     * Gateway description
     *
     * @var string
     */
    protected string $description = 'Pay securely via PayPal with credit/debit cards or PayPal account.';

    /**
     * Supported features
     *
     * @var array
     */
    protected array $supports = ['recurring', 'webhooks', 'refunds'];

    /**
     * PayPal API URLs
     */
    private const API_LIVE = 'api-m.paypal.com';
    private const API_SANDBOX = 'api-m.sandbox.paypal.com';

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();

        $this->icon = defined('WPDMPP_BASE_URL')
            ? WPDMPP_BASE_URL . 'assets/images/paypal.svg'
            : '';
    }

    /**
     * {@inheritdoc}
     */
    public function isEnabled(): bool {
        return (bool) get_wpdmpp_option('Paypal/enabled', false);
    }

    /**
     * Get PayPal mode (sandbox/production)
     *
     * @return string
     */
    public function getMode(): string {
        return get_wpdmpp_option('Paypal/Paypal_mode', 'production');
    }

    /**
     * Check if in sandbox mode
     *
     * @return bool
     */
    public function isSandbox(): bool {
        return $this->getMode() === 'sandbox';
    }

    /**
     * Get client ID based on mode
     *
     * @return string
     */
    public function getClientId(): string {
        if ($this->isSandbox()) {
            return get_wpdmpp_option('Paypal/client_id_sandbox', '');
        }
        return get_wpdmpp_option('Paypal/client_id', '');
    }

    /**
     * Get client secret based on mode
     *
     * @return string
     */
    private function getClientSecret(): string {
        if ($this->isSandbox()) {
            return get_wpdmpp_option('Paypal/client_secret_sandbox', '');
        }
        return get_wpdmpp_option('Paypal/client_secret', '');
    }

    /**
     * Get API domain based on mode
     *
     * @return string
     */
    private function getApiDomain(): string {
        return $this->isSandbox() ? self::API_SANDBOX : self::API_LIVE;
    }

    /**
     * Get access token for API calls
     *
     * @return string|false
     */
    public function getAccessToken() {
        $clientId = $this->getClientId();
        $clientSecret = $this->getClientSecret();

        if (empty($clientId) || empty($clientSecret)) {
            $this->log('Missing PayPal credentials', [], 'error');
            return false;
        }

        $auth = base64_encode($clientId . ':' . $clientSecret);
        $apiDomain = $this->getApiDomain();

        $response = wp_remote_post("https://{$apiDomain}/v1/oauth2/token", [
            'timeout' => 90,
            'headers' => [
                'Accept' => 'application/json',
                'Accept-Language' => 'en_US',
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Authorization' => 'Basic ' . $auth,
            ],
            'body' => ['grant_type' => 'client_credentials'],
        ]);

        if (is_wp_error($response)) {
            $this->log('Failed to get access token', ['error' => $response->get_error_message()], 'error');
            return false;
        }

        $data = json_decode(wp_remote_retrieve_body($response));

        if (!is_object($data) || !isset($data->access_token)) {
            $this->log('Invalid access token response', ['response' => $data], 'error');
            return false;
        }

        return $data->access_token;
    }

    /**
     * {@inheritdoc}
     */
    public function renderSettings(): string {
        $mode = $this->getMode();
        $webhook = json_decode(get_option('wpdmpp_paypal_webhook', '{}'));
        $webhookStatus = $webhook && isset($webhook->id)
            ? sprintf('<i class="fa fa-check-double"></i> WebHook is active (ID: %s)', esc_html($webhook->id))
            : '<i class="fa fa-long-arrow-left"></i> Save PayPal API info, then click the button to create webhook';

        ob_start();
        ?>
        <div class="wpdmpp-gateway-settings-form">
            <div class="form-group">
                <label><?php esc_html_e('PayPal Mode', 'wpdm-premium-packages'); ?></label>
                <select name="wpdmpp[Paypal/Paypal_mode]" class="form-control">
                    <option value="production" <?php selected($mode, 'production'); ?>>Live</option>
                    <option value="sandbox" <?php selected($mode, 'sandbox'); ?>>Sandbox (Test)</option>
                </select>
            </div>

            <div class="form-group">
                <label><?php esc_html_e('PayPal Email', 'wpdm-premium-packages'); ?></label>
                <input type="email" name="wpdmpp[Paypal/Paypal_email]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/Paypal_email')); ?>"
                       class="form-control" />
            </div>

            <hr />
            <p class="text-muted">
                <a href="https://developer.paypal.com/developer/applications/" target="_blank">PayPal Apps</a> |
                <a href="https://developer.paypal.com/developer/applications/create" target="_blank">Create New App</a>
            </p>

            <h4><?php esc_html_e('Live Credentials', 'wpdm-premium-packages'); ?></h4>

            <div class="form-group">
                <label><?php esc_html_e('Client ID', 'wpdm-premium-packages'); ?></label>
                <input type="text" name="wpdmpp[Paypal/client_id]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/client_id')); ?>"
                       class="form-control" />
            </div>

            <div class="form-group">
                <label><?php esc_html_e('Client Secret', 'wpdm-premium-packages'); ?></label>
                <input type="password" name="wpdmpp[Paypal/client_secret]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/client_secret')); ?>"
                       class="form-control" />
            </div>

            <h4><?php esc_html_e('Sandbox Credentials', 'wpdm-premium-packages'); ?></h4>

            <div class="form-group">
                <label><?php esc_html_e('Client ID (Sandbox)', 'wpdm-premium-packages'); ?></label>
                <input type="text" name="wpdmpp[Paypal/client_id_sandbox]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/client_id_sandbox')); ?>"
                       class="form-control" />
            </div>

            <div class="form-group">
                <label><?php esc_html_e('Client Secret (Sandbox)', 'wpdm-premium-packages'); ?></label>
                <input type="password" name="wpdmpp[Paypal/client_secret_sandbox]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/client_secret_sandbox')); ?>"
                       class="form-control" />
            </div>

            <hr />

            <div class="form-group">
                <label><?php esc_html_e('Cancel URL', 'wpdm-premium-packages'); ?></label>
                <input type="url" name="wpdmpp[Paypal/cancel_url]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/cancel_url', home_url('/'))); ?>"
                       class="form-control" />
            </div>

            <div class="form-group">
                <label><?php esc_html_e('Return URL', 'wpdm-premium-packages'); ?></label>
                <input type="text" name="wpdmpp[Paypal/return_url]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/return_url', '{{download_page}}')); ?>"
                       class="form-control"
                       placeholder="{{download_page}}" />
                <small class="text-muted"><?php esc_html_e('Use {{download_page}} for the order confirmation page.', 'wpdm-premium-packages'); ?></small>
            </div>

            <div class="form-group">
                <label><?php esc_html_e('Checkout Page Logo', 'wpdm-premium-packages'); ?></label>
                <input type="url" name="wpdmpp[Paypal/Paypal_image_url]"
                       value="<?php echo esc_attr(get_wpdmpp_option('Paypal/Paypal_image_url')); ?>"
                       class="form-control"
                       placeholder="150x50 px" />
            </div>

            <hr />

            <div class="form-group">
                <label><?php esc_html_e('Webhook Endpoint URL', 'wpdm-premium-packages'); ?></label>
                <input type="text" readonly value="<?php echo esc_attr(home_url('/?pmwebhook=Paypal')); ?>"
                       class="form-control" onclick="WPDM.copyTxt(this.value)" />
            </div>

            <div class="panel panel-default">
                <div class="panel-body">
                    <div class="media">
                        <div class="pull-left">
                            <button id="wpdmpp-paypal-create-webhook"
                                    type="button"
                                    class="btn btn-info"
                                    data-url="<?php echo esc_url(admin_url('admin-ajax.php?action=wpdmpp_create_pmwebhook&pm=Paypal')); ?>">
                                <?php esc_html_e('Create WebHook', 'wpdm-premium-packages'); ?>
                            </button>
                        </div>
                        <div class="media-body text-right text-success" style="line-height: 34px;">
                            <?php echo wp_kses_post($webhookStatus); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * {@inheritdoc}
     */
    public function getCheckoutFields(): string {
        // PayPal Smart Buttons are rendered via JavaScript
        return '<div id="wpdmpp-paypal-button-container" class="wpdmpp-paypal-buttons"></div>';
    }

    /**
     * {@inheritdoc}
     */
    public function processPayment(array $orderData): array {
        // For PayPal, we use Smart Buttons which handle payment on the client side
        // This method is called after PayPal confirms the payment
        $orderId = $orderData['order_id'] ?? null;
        $paypalOrderId = $orderData['paypal_order_id'] ?? null;

        if (!$orderId || !$paypalOrderId) {
            return $this->errorResponse(__('Missing order information.', 'wpdm-premium-packages'));
        }

        try {
            $capture = $this->captureOrder($paypalOrderId);

            if ($capture['status'] !== 'COMPLETED') {
                return $this->errorResponse(__('Payment was not completed.', 'wpdm-premium-packages'));
            }

            // Complete the order
            $billingInfo = $orderData['billing'] ?? [];
            Order::update([
                'payment_method' => 'Paypal',
                'trans_id' => $capture['id'],
                'billing_info' => maybe_serialize($billingInfo),
            ], $orderId);

            Order::complete_order($orderId);

            // Set session for guest orders
            Session::set('guest_order_init', uniqid(), 18000);
            Session::set('guest_order', $orderId, 18000);
            if (!empty($billingInfo['order_email'])) {
                Session::set('order_email', $billingInfo['order_email'], 18000);
            }

            // Clear cart
            if (function_exists('wpdmpp_empty_cart')) {
                wpdmpp_empty_cart();
            }

            do_action('wpdmpp_payment_completed', $orderId);

            return $this->successResponse(
                __('Payment completed successfully.', 'wpdm-premium-packages'),
                [
                    'order_id' => $orderId,
                    'redirect' => function_exists('wpdmpp_orders_page')
                        ? wpdmpp_orders_page("id={$orderId}")
                        : home_url(),
                ]
            );

        } catch (\Exception $e) {
            $this->log('Payment processing failed', ['error' => $e->getMessage()], 'error');
            return $this->errorResponse($e->getMessage());
        }
    }

    /**
     * Create a PayPal order for Smart Buttons
     *
     * @param int $orderId Local order ID
     * @param float $amount Order total
     * @param string $description Order description
     * @return array PayPal order data
     * @throws \Exception
     */
    public function createOrder(int $orderId, float $amount, string $description = ''): array {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            throw new \Exception(__('Failed to authenticate with PayPal.', 'wpdm-premium-packages'));
        }

        $apiDomain = $this->getApiDomain();
        $url = "https://{$apiDomain}/v2/checkout/orders";

        $currency = function_exists('wpdmpp_currency_code') ? wpdmpp_currency_code() : 'USD';
        $description = $description ?: sprintf(__('Order #%d', 'wpdm-premium-packages'), $orderId);

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => (string) $orderId,
                    'description' => substr($description, 0, 127),
                    'amount' => [
                        'currency_code' => $currency,
                        'value' => number_format($amount, 2, '.', ''),
                    ],
                ],
            ],
            'application_context' => [
                'brand_name' => get_bloginfo('name'),
                'landing_page' => 'NO_PREFERENCE',
                'user_action' => 'PAY_NOW',
            ],
        ];

        $response = wp_remote_post($url, [
            'timeout' => 90,
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $accessToken,
                'PayPal-Request-Id' => 'WPDMPP-' . $orderId . '-' . time(),
            ],
            'body' => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            throw new \Exception($response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $code = wp_remote_retrieve_response_code($response);

        if ($code !== 201 && $code !== 200) {
            $errorMsg = $body['message'] ?? __('Failed to create PayPal order.', 'wpdm-premium-packages');
            throw new \Exception($errorMsg);
        }

        $this->log('PayPal order created', [
            'order_id' => $orderId,
            'paypal_order_id' => $body['id'],
        ]);

        return $body;
    }

    /**
     * Capture a PayPal order after approval
     *
     * @param string $paypalOrderId PayPal order ID
     * @return array Capture response
     * @throws \Exception
     */
    public function captureOrder(string $paypalOrderId): array {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            throw new \Exception(__('Failed to authenticate with PayPal.', 'wpdm-premium-packages'));
        }

        $apiDomain = $this->getApiDomain();
        $url = "https://{$apiDomain}/v2/checkout/orders/{$paypalOrderId}/capture";

        $response = wp_remote_post($url, [
            'timeout' => 90,
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $accessToken,
            ],
            'body' => '{}',
        ]);

        if (is_wp_error($response)) {
            throw new \Exception($response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $code = wp_remote_retrieve_response_code($response);

        if ($code !== 201 && $code !== 200) {
            $errorMsg = $body['message'] ?? __('Failed to capture PayPal payment.', 'wpdm-premium-packages');
            throw new \Exception($errorMsg);
        }

        $this->log('PayPal order captured', [
            'paypal_order_id' => $paypalOrderId,
            'status' => $body['status'],
        ]);

        return $body;
    }

    /**
     * Get order details from PayPal
     *
     * @param string $paypalOrderId PayPal order ID
     * @return array|null Order details
     */
    public function getOrderDetails(string $paypalOrderId): ?array {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return null;
        }

        $apiDomain = $this->getApiDomain();
        $url = "https://{$apiDomain}/v2/checkout/orders/{$paypalOrderId}";

        $response = wp_remote_get($url, [
            'timeout' => 90,
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $accessToken,
            ],
        ]);

        if (is_wp_error($response)) {
            return null;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }

    /**
     * Handle webhook callback
     *
     * @return array
     */
    public function handleWebhook(): array {
        $payload = json_decode(file_get_contents('php://input'), true);

        if (!$payload || !isset($payload['event_type'])) {
            return $this->errorResponse('Invalid webhook payload');
        }

        $eventType = $payload['event_type'];
        $resource = $payload['resource'] ?? [];

        $this->log('Webhook received', [
            'event_type' => $eventType,
            'resource_id' => $resource['id'] ?? 'unknown',
        ]);

        switch ($eventType) {
            case 'BILLING.SUBSCRIPTION.CANCELLED':
                return $this->handleSubscriptionCancelled($payload);

            case 'PAYMENT.SALE.COMPLETED':
                return $this->handlePaymentCompleted($payload);

            case 'CHECKOUT.ORDER.APPROVED':
                return $this->handleOrderApproved($payload);

            default:
                $this->log('Unhandled webhook event', ['event_type' => $eventType]);
                return $this->successResponse('Event acknowledged');
        }
    }

    /**
     * Handle subscription cancellation webhook
     *
     * @param array $payload Webhook payload
     * @return array
     */
    private function handleSubscriptionCancelled(array $payload): array {
        $transactionId = $payload['resource']['billing_agreement_id'] ?? null;

        if (!$transactionId) {
            return $this->errorResponse('Missing transaction ID');
        }

        $order = (new Order())->getOrderByTID($transactionId);
        if ($order) {
            $this->log('Subscription cancelled', ['order_id' => $order->order_id]);
            $order->cancel();
            return $this->successResponse('Subscription cancelled');
        }

        return $this->errorResponse('Order not found');
    }

    /**
     * Handle payment completed webhook
     *
     * @param array $payload Webhook payload
     * @return array
     */
    private function handlePaymentCompleted(array $payload): array {
        $transactionId = $payload['resource']['billing_agreement_id'] ?? null;

        if (!$transactionId) {
            return $this->errorResponse('Missing transaction ID');
        }

        $order = (new Order())->getOrderByTID($transactionId);
        if ($order) {
            $this->log('Payment completed (renewal)', ['order_id' => $order->order_id]);
            Order::renewOrder($order->order_id, $transactionId);
            return $this->successResponse('Payment processed');
        }

        return $this->errorResponse('Order not found');
    }

    /**
     * Handle order approved webhook
     *
     * @param array $payload Webhook payload
     * @return array
     */
    private function handleOrderApproved(array $payload): array {
        // This is handled by client-side Smart Buttons
        return $this->successResponse('Order approval acknowledged');
    }

    /**
     * Test PayPal connection
     *
     * @return bool
     */
    public function testConnection(): bool {
        return (bool) $this->getAccessToken();
    }

    /**
     * Get Smart Buttons configuration for JavaScript
     *
     * @param int $orderId Local order ID
     * @param float $amount Order amount
     * @return array Configuration data
     */
    public function getSmartButtonsConfig(int $orderId, float $amount): array {
        return [
            'client_id' => $this->getClientId(),
            'currency' => function_exists('wpdmpp_currency_code') ? wpdmpp_currency_code() : 'USD',
            'mode' => $this->isSandbox() ? 'sandbox' : 'production',
            'order_id' => $orderId,
            'amount' => number_format($amount, 2, '.', ''),
            'create_order_url' => rest_url('wpdmpp/v1/checkout/paypal/create'),
            'capture_url' => rest_url('wpdmpp/v1/checkout/paypal/capture'),
        ];
    }
}
