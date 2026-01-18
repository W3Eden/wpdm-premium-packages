<?php
/**
 * Payment Service
 *
 * Orchestrates payment gateway registration, discovery, and processing.
 *
 * @package WPDMPP\Payment
 * @since 7.0.0
 */

namespace WPDMPP\Payment;

defined('ABSPATH') || exit;

class PaymentService {

    /**
     * Registered gateways
     *
     * @var array<string, PaymentGatewayInterface>
     */
    private array $gateways = [];

    /**
     * Gateway class map for lazy loading
     *
     * @var array<string, string>
     */
    private array $gatewayClasses = [];

    /**
     * Singleton instance
     *
     * @var PaymentService|null
     */
    private static ?PaymentService $instance = null;

    /**
     * Get singleton instance
     *
     * @return PaymentService
     */
    public static function instance(): PaymentService {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor
     */
    private function __construct() {
        $this->registerDefaultGateways();
    }

    /**
     * Register default payment gateways
     */
    private function registerDefaultGateways(): void {
        // Register built-in gateways
        $this->gatewayClasses = [
            'paypal' => Gateways\PayPalGateway::class,
            'cash' => Gateways\CashGateway::class,
            'cheque' => Gateways\ChequeGateway::class,
            'testpay' => Gateways\TestPayGateway::class,
        ];

        // Allow extensions to register additional gateways
        $this->gatewayClasses = apply_filters('wpdmpp_payment_gateways', $this->gatewayClasses);
    }

    /**
     * Register a payment gateway
     *
     * @param string $id Gateway ID
     * @param string $className Fully qualified class name
     */
    public function registerGateway(string $id, string $className): void {
        $this->gatewayClasses[$id] = $className;
    }

    /**
     * Get a gateway instance by ID
     *
     * @param string $id Gateway ID
     * @return PaymentGatewayInterface|null
     */
    public function getGateway(string $id): ?PaymentGatewayInterface {
        // Return cached instance
        if (isset($this->gateways[$id])) {
            return $this->gateways[$id];
        }

        // Lazy load from class map
        if (isset($this->gatewayClasses[$id])) {
            $className = $this->gatewayClasses[$id];
            if (class_exists($className)) {
                $this->gateways[$id] = new $className();
                return $this->gateways[$id];
            }
        }

        return null;
    }

    /**
     * Get all registered gateways
     *
     * @param bool $enabledOnly Only return enabled gateways
     * @return array<string, PaymentGatewayInterface>
     */
    public function getGateways(bool $enabledOnly = false): array {
        // Instantiate all gateways
        foreach ($this->gatewayClasses as $id => $className) {
            if (!isset($this->gateways[$id]) && class_exists($className)) {
                $this->gateways[$id] = new $className();
            }
        }

        if (!$enabledOnly) {
            return $this->gateways;
        }

        // Filter to enabled only
        return array_filter($this->gateways, function (PaymentGatewayInterface $gateway) {
            return $gateway->isEnabled();
        });
    }

    /**
     * Get available gateway options for checkout
     *
     * @return array Array of gateway data for checkout display
     */
    public function getCheckoutOptions(): array {
        $options = [];
        $enabledGateways = $this->getGateways(true);

        foreach ($enabledGateways as $gateway) {
            $options[] = [
                'id' => $gateway->getId(),
                'title' => $gateway->getTitle(),
                'description' => $gateway->getDescription(),
                'icon' => $gateway->getIcon(),
                'fields' => $gateway->getCheckoutFields(),
                'supports' => [
                    'recurring' => $gateway->supports('recurring'),
                    'refunds' => $gateway->supports('refunds'),
                ],
            ];
        }

        return $options;
    }

    /**
     * Process a payment
     *
     * @param string $gatewayId Gateway ID
     * @param array $orderData Order data
     * @return array Result with success status and data
     */
    public function processPayment(string $gatewayId, array $orderData): array {
        $gateway = $this->getGateway($gatewayId);

        if (!$gateway) {
            return [
                'success' => false,
                'message' => __('Invalid payment gateway.', 'wpdm-premium-packages'),
            ];
        }

        if (!$gateway->isEnabled()) {
            return [
                'success' => false,
                'message' => __('Payment gateway is not available.', 'wpdm-premium-packages'),
            ];
        }

        // Validate payment data
        $validation = $gateway->validatePaymentData($orderData);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'message' => __('Invalid payment data.', 'wpdm-premium-packages'),
                'errors' => $validation['errors'],
            ];
        }

        // Process the payment
        try {
            return $gateway->processPayment($orderData);
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle webhook for a gateway
     *
     * @param string $gatewayId Gateway ID
     * @return array Result
     */
    public function handleWebhook(string $gatewayId): array {
        $gateway = $this->getGateway($gatewayId);

        if (!$gateway) {
            return [
                'success' => false,
                'message' => 'Invalid gateway',
            ];
        }

        if (!$gateway->supports('webhooks')) {
            return [
                'success' => false,
                'message' => 'Gateway does not support webhooks',
            ];
        }

        // Check if gateway has webhook handler
        if (method_exists($gateway, 'handleWebhook')) {
            return $gateway->handleWebhook();
        }

        return [
            'success' => false,
            'message' => 'Webhook handler not implemented',
        ];
    }

    /**
     * Render settings for all gateways
     *
     * @return string HTML for all gateway settings
     */
    public function renderAllSettings(): string {
        $html = '';
        $gateways = $this->getGateways();

        foreach ($gateways as $gateway) {
            $html .= sprintf(
                '<div class="wpdmpp-gateway-settings" data-gateway="%s">',
                esc_attr($gateway->getId())
            );
            $html .= sprintf(
                '<h3>%s</h3>',
                esc_html($gateway->getTitle())
            );
            $html .= $gateway->renderSettings();
            $html .= '</div>';
        }

        return $html;
    }

    /**
     * Get gateway by order
     *
     * @param int|object $order Order ID or object
     * @return PaymentGatewayInterface|null
     */
    public function getGatewayByOrder($order): ?PaymentGatewayInterface {
        if (is_numeric($order)) {
            global $wpdb;
            $gatewayId = $wpdb->get_var($wpdb->prepare(
                "SELECT payment_method FROM {$wpdb->prefix}ahm_orders WHERE ID = %d",
                $order
            ));
        } elseif (is_object($order) && isset($order->payment_method)) {
            $gatewayId = $order->payment_method;
        } else {
            return null;
        }

        return $gatewayId ? $this->getGateway($gatewayId) : null;
    }
}
