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
}
