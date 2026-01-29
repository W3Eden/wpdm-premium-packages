<?php
/**
 * Legacy Order Class
 *
 * Provides backward compatibility bridge to new OrderService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Order\OrderService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Order\OrderService;

if (!defined('ABSPATH')) {
    exit;
}

class Order
{
    /**
     * Order ID
     *
     * @var string
     */
    public $order_id;

    /**
     * Order data
     *
     * @var object|null
     */
    public $order;

    /**
     * Constructor
     *
     * @param string $orderId
     */
    public function __construct($orderId = '')
    {
        if ($orderId) {
            $this->order_id = $orderId;
            $this->order = $this->getOrder($orderId);
        }
    }

    /**
     * Get the new OrderService instance
     *
     * @return OrderService|null
     */
    public static function service(): ?OrderService
    {
        if (class_exists(OrderService::class)) {
            return OrderService::instance();
        }
        return null;
    }

    /**
     * Create new order from cart
     *
     * @return string|false Order ID or false on failure
     */
    public function open()
    {
        global $wpdb;

        $cart = WPDMPP()->cart->getCart();
        if (empty($cart)) {
            return false;
        }

        // Generate order ID
        $orderId = 'WPDMPP' . strtoupper(uniqid());

        // Get billing info
        $billing = wpdm_query_var('billing', 'array');
        $paymentMethod = wpdm_query_var('method', 'txt');

        // Calculate totals
        $subtotal = wpdmpp_get_cart_subtotal();
        $discount = wpdmpp_get_cart_discount();
        $total = wpdmpp_get_cart_total();

        // Get user ID
        $userId = get_current_user_id();

        // Insert order
        $wpdb->insert(
            $wpdb->prefix . 'ahm_orders',
            [
                'order_id' => $orderId,
                'uid' => $userId,
                'total' => $total,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'coupon_discount' => $discount,
                'payment_method' => $paymentMethod,
                'order_status' => 'Processing',
                'payment_status' => 'Processing',
                'billing_info' => maybe_serialize($billing),
                'date' => time(),
                'year' => date('Y'),
                'items' => count($cart),
            ],
            ['%s', '%d', '%f', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%d', '%s', '%d']
        );

        if (!$wpdb->insert_id) {
            return false;
        }

        // Insert order items
        foreach ($cart as $productId => $item) {
            $price = (float) ($item['price'] ?? 0);
            $prices = (float) ($item['prices'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 1);

            $wpdb->insert(
                $wpdb->prefix . 'ahm_order_items',
                [
                    'oid' => $orderId,
                    'pid' => $productId,
                    'price' => $price,
                    'prices' => $prices,
                    'quantity' => $quantity,
                    'variations' => maybe_serialize($item['variation'] ?? []),
                    'license' => $item['license'] ?? '',
                    'date' => time(),
                ],
                ['%s', '%d', '%f', '%f', '%d', '%s', '%s', '%d']
            );
        }

        $this->order_id = $orderId;

        do_action('wpdmpp_new_order_created', $orderId);

        return $orderId;
    }

    /**
     * Get order by ID
     *
     * @param string $orderId
     * @return object|null
     */
    public function getOrder($orderId)
    {
        global $wpdb;

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s",
            $orderId
        ));
    }

    /**
     * Get order by transaction ID
     *
     * @param string $transId
     * @return object|null
     */
    public function getOrderByTID($transId)
    {
        global $wpdb;

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE trans_id = %s",
            $transId
        ));
    }

    /**
     * Complete order
     *
     * @param string $orderId
     * @param string $transId
     * @return bool
     */
    public function complete_order($orderId, $transId = '')
    {
        $service = self::service();
        if ($service) {
            return $service->completeOrder($orderId, true, '');
        }

        return self::update([
            'order_status' => 'Completed',
            'payment_status' => 'Completed',
            'trans_id' => $transId,
        ], $orderId);
    }

    /**
     * Update order
     *
     * @param array  $data
     * @param string $orderId
     * @return bool
     */
    public static function update($data, $orderId): bool
    {
        global $wpdb;

        $result = $wpdb->update(
            $wpdb->prefix . 'ahm_orders',
            $data,
            ['order_id' => $orderId]
        );

        return $result !== false;
    }

    /**
     * Get order meta
     *
     * @param string $orderId
     * @param string $key
     * @return mixed
     */
    public static function getMeta($orderId, $key)
    {
        global $wpdb;

        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s",
            $orderId
        ));

        if (!$order) {
            return null;
        }

        $meta = maybe_unserialize($order->order_notes ?? '');
        if (!is_array($meta)) {
            $meta = [];
        }

        return $meta[$key] ?? null;
    }

    /**
     * Update order meta
     *
     * @param string $orderId
     * @param string $key
     * @param mixed  $value
     * @return bool
     */
    public static function updateMeta($orderId, $key, $value): bool
    {
        global $wpdb;

        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT order_notes FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s",
            $orderId
        ));

        $meta = [];
        if ($order && $order->order_notes) {
            $meta = maybe_unserialize($order->order_notes);
            if (!is_array($meta)) {
                $meta = [];
            }
        }

        $meta[$key] = $value;

        return self::update(['order_notes' => maybe_serialize($meta)], $orderId);
    }

    /**
     * Get order items
     *
     * @param string $orderId
     * @return array
     */
    public static function getItems($orderId): array
    {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s",
            $orderId
        ));
    }

    /**
     * Calculate item cost (line total with discounts)
     *
     * @param object|array $item Order item
     * @param bool $format Whether to format the price
     * @return float|string
     */
    public function itemCost($item, $format = false)
    {
        // Convert object to array if needed
        if (is_object($item)) {
            $item = (array) $item;
        }

        $price = (float) ($item['price'] ?? 0);
        $gigsCost = (float) ($item['prices'] ?? 0);

        // If gigs_cost not set, calculate from extra_gigs array
        if ($gigsCost === 0.0 && !empty($item['extra_gigs'])) {
            $extraGigs = $item['extra_gigs'];
            if (is_string($extraGigs)) {
                $extraGigs = maybe_unserialize($extraGigs);
            }
            if (is_array($extraGigs)) {
                foreach ($extraGigs as $gig) {
                    $gigsCost += (float) ($gig['option_price'] ?? $gig['price'] ?? 0);
                }
            }
        }

        $quantity = (int) ($item['quantity'] ?? 1);
        $cost = ($price + $gigsCost) * $quantity;

        // Apply role discount
        $roleDiscount = (float) ($item['role_discount'] ?? $item['discount_amount'] ?? 0);
        $cost -= $roleDiscount;

        // Apply coupon discount
        $couponDiscount = (float) ($item['coupon_discount'] ?? $item['coupon_amount'] ?? 0);
        $cost -= $couponDiscount;

        $cost = max(0, $cost);

        if ($format) {
            return wpdmpp_price_format($cost);
        }

        return $cost;
    }

    /**
     * Calculate total cost of all items
     *
     * @param array $items Order items
     * @return float
     */
    public function itemsCost($items): float
    {
        $total = 0;
        foreach ($items as $item) {
            $total += $this->itemCost($item);
        }
        return $total;
    }

    /**
     * Get purchased files for user
     *
     * @param int $userId
     * @return array
     */
    public function getPurchasedFiles($userId): array
    {
        global $wpdb;

        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT oi.pid, oi.oid, oi.license
             FROM {$wpdb->prefix}ahm_order_items oi
             INNER JOIN {$wpdb->prefix}ahm_orders o ON o.order_id = oi.oid
             WHERE o.uid = %d
             AND o.payment_status = 'Completed'",
            $userId
        ));

        $files = [];
        foreach ($items as $item) {
            $packageFiles = get_post_meta($item->pid, '__wpdm_files', true);
            if (is_array($packageFiles)) {
                $files = array_merge($files, $packageFiles);
            }
        }

        return array_unique($files);
    }

    /**
     * Recalculate order totals
     *
     * @param string $orderId
     * @return bool
     */
    public function reCalculate($orderId): bool
    {
        global $wpdb;

        $items = self::getItems($orderId);
        if (empty($items)) {
            return false;
        }

        $subtotal = 0;
        foreach ($items as $item) {
            $price = (float) $item->price + (float) ($item->prices ?? 0);
            $quantity = (int) $item->quantity;
            $subtotal += $price * $quantity;
        }

        $order = $this->getOrder($orderId);
        $discount = (float) ($order->discount ?? 0);
        $tax = (float) ($order->tax ?? 0);

        $total = $subtotal - $discount + $tax;
        $total = max(0, $total);

        return self::update([
            'subtotal' => $subtotal,
            'total' => $total,
        ], $orderId);
    }
}
