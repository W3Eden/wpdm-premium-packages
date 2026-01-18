<?php
/**
 * Order Service
 *
 * Main orchestration class for order operations.
 * Provides a unified API for creating, managing, and completing orders.
 *
 * @package WPDMPP\Order
 * @since 7.0.0
 */

namespace WPDMPP\Order;

use WPDMPP\Order\Repository\DatabaseRepository;
use WPDM\__\Session;
use WPDM\__\Email;

defined('ABSPATH') || exit;

class OrderService {

    /**
     * Singleton instance
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Order repository
     *
     * @var OrderRepositoryInterface
     */
    private OrderRepositoryInterface $repository;

    /**
     * Get singleton instance
     *
     * @return self
     */
    public static function instance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor for singleton
     */
    private function __construct() {
        $this->repository = new DatabaseRepository();
    }

    /**
     * Set a custom repository
     *
     * @param OrderRepositoryInterface $repository
     * @return void
     */
    public function setRepository(OrderRepositoryInterface $repository): void {
        $this->repository = $repository;
    }

    /**
     * Get the repository
     *
     * @return OrderRepositoryInterface
     */
    public function getRepository(): OrderRepositoryInterface {
        return $this->repository;
    }

    /**
     * Create an order from cart
     *
     * @param array  $cartItems     Cart items
     * @param array  $billingInfo   Billing information
     * @param string $paymentMethod Payment method
     * @return Order|false
     */
    public function createFromCart(array $cartItems, array $billingInfo = [], string $paymentMethod = '') {
        if (empty($cartItems)) {
            return false;
        }

        // Get billing info from request if not provided
        if (empty($billingInfo) && function_exists('wpdm_query_var')) {
            $billingInfo = wpdm_query_var('billing') ?: [];
        }

        // Get payment method from request if not provided
        if (empty($paymentMethod) && function_exists('wpdm_query_var')) {
            $paymentMethod = wpdm_query_var('method') ?: '';
        }

        // Calculate cart totals
        $subtotal = 0;
        $couponDiscount = 0;
        $roleDiscount = 0;

        foreach ($cartItems as $productId => $item) {
            $price = (float) ($item['price'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 1);
            $subtotal += $price * $quantity;
            $couponDiscount += (float) ($item['coupon_amount'] ?? 0);
            $roleDiscount += (float) ($item['discount_amount'] ?? 0);
        }

        // Calculate tax
        $billingCountry = $billingInfo['country'] ?? '';
        $billingState = $billingInfo['state'] ?? '';
        $tax = 0;

        if (function_exists('WPDMPP') && is_callable([WPDMPP()->cart, 'calculateTax'])) {
            $tax = WPDMPP()->cart->calculateTax(
                $subtotal - $couponDiscount - $roleDiscount,
                $billingCountry,
                $billingState,
                false
            );
        }

        $total = $subtotal - $couponDiscount - $roleDiscount + $tax;

        // Get coupon code from cart
        $couponCode = '';
        if (function_exists('WPDMPP') && is_callable([WPDMPP()->cart, 'getCoupon'])) {
            $couponCode = WPDMPP()->cart->getCoupon('code') ?? '';
        }

        // Create order entity
        $order = Order::fromCart($cartItems, $billingInfo, $paymentMethod);
        $order->setSubtotal($subtotal);
        $order->setCouponDiscount($couponDiscount);
        $order->setCartDiscount($roleDiscount);
        $order->setTax($tax);
        $order->setTotal($total);
        $order->setCouponCode($couponCode);
        $order->setAutoRenew((bool) get_wpdmpp_option('auto_renew', 0));

        // Save to database
        $saved = $this->repository->save($order);

        if (!$saved) {
            if (class_exists('\WPDMPP\Libs\Logger')) {
                \WPDMPP\Libs\Logger::error('Order creation failed - database insert error', [
                    'order_id' => $order->getOrderId(),
                    'user_id' => $order->getUserId(),
                    'total' => $total,
                    'items_count' => count($cartItems),
                ]);
            }
            return false;
        }

        // Store order ID in session
        if (class_exists('\WPDM\__\Session')) {
            Session::set('orderid', $order->getOrderId());
        }

        // Log order creation
        if (class_exists('\WPDMPP\Libs\Logger')) {
            \WPDMPP\Libs\Logger::order($order->getOrderId(), 'New order created', [
                'user_id' => $order->getUserId(),
                'total' => $total,
                'items_count' => count($cartItems),
            ]);
        }

        // Fire action hook
        do_action('wpdmpp_new_order_created', $order->getOrderId());
        do_action('wpdmpp_order_created', $order);

        return $order;
    }

    /**
     * Get an order by ID
     *
     * @param string $orderId Order ID
     * @return Order|null
     */
    public function getOrder(string $orderId): ?Order {
        return $this->repository->find($orderId);
    }

    /**
     * Get an order by transaction ID
     *
     * @param string $transactionId Transaction ID
     * @return Order|null
     */
    public function getOrderByTransactionId(string $transactionId): ?Order {
        return $this->repository->findByTransactionId($transactionId);
    }

    /**
     * Get orders for a user
     *
     * @param int  $userId        User ID
     * @param bool $completedOnly Only completed/expired orders
     * @return Order[]
     */
    public function getUserOrders(int $userId, bool $completedOnly = false): array {
        return $this->repository->findByUser($userId, $completedOnly);
    }

    /**
     * Get orders with pagination
     *
     * @param array $args Query arguments
     * @return array ['orders' => Order[], 'total' => int]
     */
    public function getOrders(array $args = []): array {
        return $this->repository->findAll($args);
    }

    /**
     * Update an order
     *
     * @param array  $data    Data to update
     * @param string $orderId Order ID
     * @return bool
     */
    public function updateOrder(array $data, string $orderId): bool {
        $result = $this->repository->update($data, $orderId);

        if ($result) {
            do_action('wpdmpp_order_updated', $orderId, $data);
        }

        return $result;
    }

    /**
     * Complete an order
     *
     * @param string      $orderId       Order ID
     * @param bool        $sendEmail     Send confirmation email
     * @param string|null $paymentMethod Payment method used
     * @return bool
     */
    public function completeOrder(string $orderId, bool $sendEmail = true, ?string $paymentMethod = null): bool {
        // Handle renewal suffix
        if (strpos($orderId, 'renew') !== false) {
            $parts = explode('_', $orderId);
            $orderId = $parts[0];
        }

        $order = $this->repository->find($orderId);
        if (!$order) {
            if (class_exists('\WPDMPP\Libs\Logger')) {
                \WPDMPP\Libs\Logger::warning('complete_order called for non-existent order', [
                    'order_id' => $orderId,
                ]);
            }
            return false;
        }

        // Clear carts
        if (function_exists('wpdmpp_clear_user_cart')) {
            wpdmpp_clear_user_cart($order->getUserId());
        }
        if (function_exists('wpdmpp_empty_cart')) {
            wpdmpp_empty_cart();
        }

        // Calculate expiration date
        $validityPeriod = (int) get_wpdmpp_option('order_validity_period', 0);
        $expireDate = $validityPeriod > 0 ? strtotime("+{$validityPeriod} days") : 0;
        $autoRenew = (bool) get_wpdmpp_option('auto_renew', 0);

        $updateData = [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_COMPLETED,
            'expire_date' => $expireDate,
            'auto_renew' => (int) $autoRenew,
        ];

        // Update date only if order was processing
        if ($order->isProcessing()) {
            $updateData['date'] = time();
        }

        $this->repository->update($updateData, $orderId);

        // Handle guest session
        if (!is_user_logged_in()) {
            if (class_exists('\WPDM\__\Session')) {
                Session::set('guest_order', $orderId, 18000);
                Session::set('order_email', $order->getBillingEmail(), 18000);
            }
        } else {
            // Add user as customer
            if (class_exists('\WPDMPP\Libs\User')) {
                \WPDMPP\Libs\User::addCustomer($order->getUserId());
                \WPDMPP\Libs\User::processActiveRoles($order->getUserId());
            }
        }

        // Check if this is a renewal
        $wasExpired = $order->getOrderStatus() === Order::STATUS_EXPIRED;

        if ($wasExpired) {
            // Add renewal record
            $this->repository->addRenewal(
                $orderId,
                $order->getTotal(),
                $order->getTransactionId()
            );

            if (class_exists('\WPDMPP\Libs\Logger')) {
                \WPDMPP\Libs\Logger::order($orderId, 'Order renewed', [
                    'user_id' => $order->getUserId(),
                    'total' => $order->getTotal(),
                    'payment_method' => $paymentMethod,
                ]);
            }

            do_action('wpdmpp_order_renewed', $orderId);
        } else {
            if (class_exists('\WPDMPP\Libs\Logger')) {
                \WPDMPP\Libs\Logger::order($orderId, 'Order completed', [
                    'user_id' => $order->getUserId(),
                    'total' => $order->getTotal(),
                    'payment_method' => $paymentMethod ?? $order->getPaymentMethod(),
                ]);
            }

            do_action('wpdmpp_order_completed', $orderId);
        }

        // Increase coupon usage
        $couponCode = $order->getCouponCode();
        $couponDiscount = $order->getCouponDiscount();

        if ($couponDiscount > 0 && !empty($couponCode) && class_exists('\WPDMPP\Libs\CouponCodes')) {
            \WPDMPP\Libs\CouponCodes::increase_coupon_usage_count([
                'coupon_code' => $couponCode,
                'coupon_discount' => $couponDiscount,
            ]);
        }

        // Send emails
        if ($sendEmail) {
            $this->sendCompletionEmails($order, $wasExpired);
        }

        return true;
    }

    /**
     * Renew an order
     *
     * @param string      $orderId        Order ID
     * @param string      $subscriptionId Subscription ID
     * @param bool        $sendEmail      Send notification email
     * @param int|null    $timestamp      Renewal timestamp
     * @param string|null $invoice        Invoice reference
     * @return bool
     */
    public function renewOrder(
        string $orderId,
        string $subscriptionId = '',
        bool $sendEmail = true,
        ?int $timestamp = null,
        ?string $invoice = null
    ): bool {
        $order = null;

        // Try to find by order ID or subscription/transaction ID
        if (!empty($subscriptionId)) {
            $order = $this->repository->findByTransactionId($subscriptionId);
        }

        if (!$order) {
            $order = $this->repository->find($orderId);
        }

        if (!$order) {
            return false;
        }

        // Calculate new expiration date
        $validityPeriod = (int) get_wpdmpp_option('order_validity_period', 365);
        $baseTimestamp = $timestamp ?? time();
        $expireDate = $validityPeriod > 0 ? $baseTimestamp + ($validityPeriod * 86400) : 0;

        // Update order
        $this->repository->update([
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_COMPLETED,
            'auto_renew' => 1,
            'expire_date' => $expireDate,
        ], $order->getOrderId());

        // Add renewal record
        $this->repository->addRenewal(
            $order->getOrderId(),
            $order->getTotal(),
            $subscriptionId,
            $invoice ?? ''
        );

        do_action('wpdmpp_order_renewed', $order->getOrderId());

        // Send email
        if ($sendEmail) {
            $this->sendRenewalEmail($order);
        }

        return true;
    }

    /**
     * Cancel an order
     *
     * @param string $orderId Order ID
     * @param string $reason  Cancellation reason
     * @return bool
     */
    public function cancelOrder(string $orderId, string $reason = ''): bool {
        $order = $this->repository->find($orderId);
        if (!$order || !$order->canBeCancelled()) {
            return false;
        }

        $this->repository->update([
            'order_status' => Order::STATUS_CANCELLED,
        ], $orderId);

        if (!empty($reason)) {
            $this->repository->addNote($orderId, "Order cancelled: {$reason}");
        }

        if (class_exists('\WPDMPP\Libs\Logger')) {
            \WPDMPP\Libs\Logger::order($orderId, 'Order cancelled', [
                'user_id' => $order->getUserId(),
                'reason' => $reason,
            ]);
        }

        do_action('wpdmpp_order_cancelled', $orderId, $reason);

        return true;
    }

    /**
     * Expire an order
     *
     * @param string $orderId Order ID
     * @return bool
     */
    public function expireOrder(string $orderId): bool {
        $order = $this->repository->find($orderId);
        if (!$order) {
            return false;
        }

        $this->repository->update([
            'order_status' => Order::STATUS_EXPIRED,
        ], $orderId);

        if (class_exists('\WPDMPP\Libs\Logger')) {
            \WPDMPP\Libs\Logger::order($orderId, 'Order expired', [
                'user_id' => $order->getUserId(),
            ]);
        }

        do_action('wpdmpp_order_expired', $orderId);

        return true;
    }

    /**
     * Refund an order
     *
     * @param string     $orderId Order ID
     * @param float|null $amount  Refund amount (null for full refund)
     * @param string     $reason  Refund reason
     * @return bool
     */
    public function refundOrder(string $orderId, ?float $amount = null, string $reason = ''): bool {
        $order = $this->repository->find($orderId);
        if (!$order || !$order->canBeRefunded()) {
            return false;
        }

        // Calculate refund amount
        if ($amount === null) {
            $amount = $order->getTotal() - $order->getRefund();
        }

        $totalRefund = $order->getRefund() + $amount;

        // Determine if full refund
        $isFullRefund = $totalRefund >= $order->getTotal();

        $this->repository->update([
            'refund' => $totalRefund,
            'order_status' => $isFullRefund ? Order::STATUS_REFUNDED : $order->getOrderStatus(),
        ], $orderId);

        if (!empty($reason)) {
            $this->repository->addNote($orderId, "Refund ({$amount}): {$reason}");
        }

        if (class_exists('\WPDMPP\Libs\Logger')) {
            \WPDMPP\Libs\Logger::order($orderId, 'Order refunded', [
                'user_id' => $order->getUserId(),
                'amount' => $amount,
                'reason' => $reason,
            ]);
        }

        do_action('wpdmpp_order_refunded', $orderId, $amount, $reason);

        return true;
    }

    /**
     * Delete an order
     *
     * @param string $orderId Order ID
     * @return bool
     */
    public function deleteOrder(string $orderId): bool {
        $order = $this->repository->find($orderId);
        if (!$order) {
            return false;
        }

        $result = $this->repository->delete($orderId);

        if ($result) {
            do_action('wpdmpp_order_deleted', $orderId);
        }

        return $result;
    }

    /**
     * Add a note to an order
     *
     * @param string $orderId Order ID
     * @param string $note    Note content
     * @param string $author  Note author
     * @return bool
     */
    public function addNote(string $orderId, string $note, string $author = ''): bool {
        return $this->repository->addNote($orderId, $note, $author);
    }

    /**
     * Get purchased items for a user
     *
     * @param int|null $userId User ID (current user if null)
     * @return array
     */
    public function getPurchasedItems(?int $userId = null): array {
        if ($userId === null) {
            $userId = get_current_user_id();
        }

        if (!$userId) {
            return [];
        }

        return $this->repository->getPurchasedItems($userId);
    }

    /**
     * Check if user has purchased a product
     *
     * @param int      $productId Product ID
     * @param int|null $userId    User ID (current user if null)
     * @return bool
     */
    public function hasPurchased(int $productId, ?int $userId = null): bool {
        if ($userId === null) {
            $userId = get_current_user_id();
        }

        if (!$userId) {
            return false;
        }

        return $this->repository->hasPurchased($productId, $userId);
    }

    /**
     * Get order statistics
     *
     * @return array
     */
    public function getStatistics(): array {
        $repo = $this->repository;

        // Get counts by status
        $countByStatus = [];
        if ($repo instanceof DatabaseRepository) {
            $countByStatus = $repo->getCountByStatus();
        }

        return [
            'total' => $this->repository->count(),
            'completed' => $this->repository->count(['status' => Order::STATUS_COMPLETED]),
            'processing' => $this->repository->count(['status' => Order::STATUS_PROCESSING]),
            'expired' => $this->repository->count(['status' => Order::STATUS_EXPIRED]),
            'cancelled' => $this->repository->count(['status' => Order::STATUS_CANCELLED]),
            'by_status' => $countByStatus,
        ];
    }

    /**
     * Send order completion emails
     *
     * @param Order $order     Order object
     * @param bool  $isRenewal Is this a renewal
     * @return void
     */
    private function sendCompletionEmails(Order $order, bool $isRenewal = false): void {
        if (!class_exists('\WPDM\__\Email')) {
            return;
        }

        $settings = get_option('_wpdmpp_settings');
        $logo = !empty($settings['logo_url'])
            ? "<img src='{$settings['logo_url']}' alt='" . get_bloginfo('name') . "'/>"
            : get_bloginfo('name');

        $buyerEmail = $order->getBillingEmail();
        $name = $order->getBillingName();

        // Get buyer info from user if not in billing
        $userId = $order->getUserId();
        if ($userId && empty($buyerEmail)) {
            $userInfo = get_userdata($userId);
            if ($userInfo) {
                $name = $userInfo->display_name;
                $buyerEmail = $userInfo->user_email;
            }
        }

        $orderId = $order->getOrderId();

        $params = [
            'date' => wp_date(get_option('date_format'), time()),
            'homeurl' => home_url('/'),
            'sitename' => get_bloginfo('name'),
            'order_link' => "<a href='" . $order->getOrderUrl() . "'>" . $order->getOrderUrl() . "</a>",
            'register_link' => "<a href='" . $order->getOrderUrl() . "'>" . $order->getOrderUrl() . "</a>",
            'name' => $name,
            'orderid' => $orderId,
            'to_email' => $buyerEmail,
            'order_url' => $order->getOrderUrl(),
            'guest_order_url' => $order->getGuestOrderUrl(),
            'order_url_admin' => $order->getAdminUrl(),
            'img_logo' => $logo,
            'payment_method' => $order->getPaymentMethodLabel(),
            'order_total' => $order->getFormattedTotal(),
        ];

        // Build items table
        $params['items'] = $this->buildItemsTable($order);

        // Send to buyer
        if (!$userId) {
            Email::send('purchase-confirmation-guest', $params);
        } else {
            Email::send('purchase-confirmation', $params);
        }

        // Send to admin
        $params['to_email'] = get_option('admin_email');
        Email::send('sale-notification', $params);
    }

    /**
     * Send renewal email
     *
     * @param Order $order Order object
     * @return void
     */
    private function sendRenewalEmail(Order $order): void {
        if (!class_exists('\WPDM\__\Email')) {
            return;
        }

        $settings = get_option('_wpdmpp_settings');
        $logo = !empty($settings['logo_url'])
            ? "<img src='{$settings['logo_url']}' alt='" . get_bloginfo('name') . "'/>"
            : get_bloginfo('name');

        $buyerEmail = $order->getBillingEmail();
        $name = $order->getBillingName();

        $userId = $order->getUserId();
        if ($userId && empty($buyerEmail)) {
            $userInfo = get_userdata($userId);
            if ($userInfo) {
                $name = $userInfo->display_name;
                $buyerEmail = $userInfo->user_email;
            }
        }

        $params = [
            'date' => wp_date(get_option('date_format'), time()),
            'homeurl' => home_url('/'),
            'sitename' => get_bloginfo('name'),
            'order_link' => "<a href='" . $order->getOrderUrl() . "'>" . $order->getOrderUrl() . "</a>",
            'register_link' => "<a href='" . $order->getOrderUrl() . "'>" . $order->getOrderUrl() . "</a>",
            'name' => $name,
            'orderid' => $order->getOrderId(),
            'to_email' => $buyerEmail,
            'order_url' => $order->getOrderUrl(),
            'order_url_admin' => $order->getAdminUrl(),
            'img_logo' => $logo,
        ];

        Email::send('renew-confirmation', $params);
    }

    /**
     * Build items table HTML for emails
     *
     * @param Order $order Order object
     * @return string
     */
    private function buildItemsTable(Order $order): string {
        $currencySign = $order->getCurrencySign();
        $items = $order->getItems();

        $html = "<table class='email cart-table' style='width: 100%;border: 0;' cellpadding='0' cellspacing='0'>";
        $html .= "<tr><th>Product Name</th><th>License</th><th style='width:80px;text-align:right'>Price</th></tr>";

        foreach ($items as $item) {
            $productName = $item->getProductName();
            $licenseName = $item->getLicenseName() ?: '&mdash;';
            $price = $currencySign . number_format($item->getPrice(), 2);

            if ($item->getProductType() !== 'dynamic') {
                $productName = "<a href='" . get_permalink($item->getProductId()) . "'>{$productName}</a>";
            }

            $html .= "<tr><td>{$productName}</td><td>{$licenseName}</td><td style='width:80px;text-align:right'>{$price}</td></tr>";
        }

        // Add cart total
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item->getLineTotal();
        }

        $html .= "<tr><th colspan='2' style='text-align: right'>" . __('Cart Total', 'wpdm-premium-packages') . "</th>";
        $html .= "<th style='text-align: right'>" . $currencySign . number_format($subtotal, 2) . "</th></tr>";

        // Add coupon discount
        if ($order->getCouponDiscount() > 0) {
            $html .= "<tr><th colspan='2' style='text-align: right'>" . __('Coupon Discount', 'wpdm-premium-packages') . "</th>";
            $html .= "<th style='text-align: right'>-" . $currencySign . number_format($order->getCouponDiscount(), 2) . "</th></tr>";
        }

        // Add tax
        if ($order->getTax() > 0) {
            $html .= "<tr><th colspan='2' style='text-align: right'>" . __('Tax', 'wpdm-premium-packages') . "</th>";
            $html .= "<th style='text-align: right'>" . $currencySign . number_format($order->getTax(), 2) . "</th></tr>";
        }

        // Add order total
        $html .= "<tr><th colspan='2' style='text-align: right'>" . __('Order Total', 'wpdm-premium-packages') . "</th>";
        $html .= "<th style='text-align: right'>" . $order->getFormattedTotal() . "</th></tr>";

        $html .= "</table>";

        return $html;
    }

    /**
     * Recalculate order totals
     *
     * @param string $orderId Order ID
     * @return bool
     */
    public function recalculateTotals(string $orderId): bool {
        $order = $this->repository->find($orderId);
        if (!$order) {
            return false;
        }

        $order->recalculateTotals();
        return $this->repository->save($order);
    }

    /**
     * Check and expire old orders
     *
     * @return int Number of expired orders
     */
    public function processExpiredOrders(): int {
        global $wpdb;

        $now = time();
        $ordersTable = $wpdb->prefix . 'ahm_orders';

        // Find and expire orders
        $expiredOrders = $wpdb->get_col($wpdb->prepare(
            "SELECT order_id FROM {$ordersTable}
            WHERE expire_date > 0 AND expire_date < %d
            AND order_status = 'Completed'",
            $now
        ));

        $count = 0;
        foreach ($expiredOrders as $orderId) {
            if ($this->expireOrder($orderId)) {
                $count++;
            }
        }

        return $count;
    }
}
