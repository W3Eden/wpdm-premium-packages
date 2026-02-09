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
     * Get all orders for a user
     *
     * @param int $userId User ID
     * @param bool $completedOnly Whether to return only completed orders
     * @return array
     */
    public function getOrders(int $userId, bool $completedOnly = false): array
    {
        global $wpdb;

        $sql = "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE uid = %d";

        if ($completedOnly) {
            $sql .= " AND payment_status = 'Completed'";
        }

        $sql .= " ORDER BY date DESC";

        return $wpdb->get_results($wpdb->prepare($sql, $userId)) ?: [];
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

    /**
     * Get order items as array (legacy method name)
     *
     * @param string $orderId
     * @return array
     */
    public static function GetOrderItems($orderId): array
    {
        global $wpdb;

        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s",
            $orderId
        ), ARRAY_A);

        return is_array($items) ? $items : [];
    }

    /**
     * Update order items
     *
     * @param array  $cart_data Cart data array
     * @param string $orderId   Order ID
     * @param bool   $admin     Whether this is an admin operation
     * @return bool
     */
    public static function UpdateOrderItems($cart_data, $orderId, $admin = false): bool
    {
        global $wpdb;

        $cart_data = maybe_unserialize($cart_data);
        $order = new Order($orderId);

        if (!$order->order) {
            return false;
        }

        if ($order->order->order_status !== 'Processing' && !$admin) {
            return false;
        }

        $time = $order->order->date ?? time();

        // Delete existing items
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s",
            $orderId
        ));

        if (empty($cart_data)) {
            return true;
        }

        foreach ($cart_data as $pid => $cdt) {
            $product_type = wpdm_valueof($cdt, 'product_type');
            $coupon = wpdm_valueof($cdt, 'coupon');
            $coupon_amount = (float) wpdm_valueof($cdt, 'coupon_amount', 0);
            $role_disc = (float) wpdm_valueof($cdt, 'discount_amount', 0);
            $product_name = wpdm_valueof($cdt, 'product_name');

            // Seller ID
            $sid = $product_type === 'dynamic' ? 0 : (int) get_post_field('post_author', $pid);
            // Customer ID
            $cid = (int) ($order->order->uid ?? 0);

            $wpdb->insert(
                "{$wpdb->prefix}ahm_order_items",
                [
                    'oid' => $orderId,
                    'pid' => $pid,
                    'product_type' => $product_type,
                    'product_name' => $product_name,
                    'license' => maybe_serialize($cdt['license'] ?? []),
                    'quantity' => (int) ($cdt['quantity'] ?? 1),
                    'price' => (float) ($cdt['price'] ?? 0),
                    'extra_gigs' => maybe_serialize($cdt['extra_gigs'] ?? []),
                    'coupon' => $coupon,
                    'coupon_discount' => $coupon_amount,
                    'role_discount' => $role_disc,
                    'site_commission' => 0,
                    'date' => wp_date("Y-m-d H:i:s", $time),
                    'year' => wp_date('Y', $time),
                    'month' => wp_date('m', $time),
                    'day' => wp_date('d', $time),
                    'sid' => $sid,
                    'cid' => $cid
                ]
            );
        }

        return true;
    }

    /**
     * Display user order details
     *
     * @param string|null $order_id Order ID
     * @return void
     */
    public static function userOrderDetails($order_id = null)
    {
        global $wpdb, $wpdmpp_settings;

        $current_user = wp_get_current_user();

        if (!wpdm_query_var('udb_page') || !$order_id) {
            $order_id = wpdm_query_var('id');
        }

        if (!$order_id) {
            \WPDM\__\Messages::error(__('Invalid Order ID!', 'wpdm-premium-packages'));
            return;
        }

        $orderObj = new Order($order_id);
        $order = $orderObj->getOrder($order_id);

        if (!$order) {
            \WPDM\__\Messages::error(__('Invalid Order ID!', 'wpdm-premium-packages'));
            return;
        }

        $csign = wpdmpp_currency_sign();
        $csign_before = wpdmpp_currency_sign_position() == 'before' ? $csign : '';
        $csign_after = wpdmpp_currency_sign_position() == 'after' ? $csign : '';
        $link = wpdm_query_var('udb_page') ? get_permalink() . "?udb_page=purchases/" : get_permalink();

        // Check order status and set expire date if needed
        if ($order->expire_date == 0 && get_wpdmpp_option('order_validity_period', 365) > 0) {
            $expire_date = $order->date + (get_wpdmpp_option('order_validity_period', 365) * 86400);
            self::update(['expire_date' => $expire_date], $order_id);
            if (time() > $expire_date) {
                self::update([
                    'order_status' => 'Expired',
                    'payment_status' => 'Expired'
                ], $order_id);
                $order->order_status = 'Expired';
                $order->payment_status = 'Expired';
            }
        }

        $date = wp_date("Y-m-d h:i a", $order->date);
        $expire_date = $order->expire_date;

        $renews = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_order_renews WHERE order_id = %s",
            $order_id
        ));

        // Assign guest order to current user if applicable
        if ($order->uid == 0 && is_user_logged_in()) {
            $order->uid = $current_user->ID;
            self::update(['uid' => $current_user->ID], $order_id);
        }

        if ($order->uid == $current_user->ID || current_user_can('manage_options')) {
            $order->currency = maybe_unserialize($order->currency);
            $csign = isset($order->currency['sign']) ? $order->currency['sign'] : '$';
            $csign_before = wpdmpp_currency_sign_position() == 'before' ? $csign : '';
            $csign_after = wpdmpp_currency_sign_position() == 'after' ? $csign : '';
            $cart_data = maybe_unserialize($order->cart_data);
            $items = self::GetOrderItems($order_id);

            // Handle legacy orders without items in order_items table
            if (is_array($items) && count($items) == 0 && is_array($cart_data)) {
                $new_cart_data = [];
                $new_order_items = [];
                foreach ($cart_data as $pid => $noi) {
                    $newi = get_posts([
                        'post_type' => 'wpdmpro',
                        'meta_key' => '__wpdm_legacy_id',
                        'meta_value' => $pid
                    ]);
                    if (is_array($newi) && count($newi) > 0) {
                        $new_cart_data[$newi[0]->ID] = [
                            "quantity" => $noi,
                            "variation" => "",
                            "price" => get_post_meta($newi[0]->ID, "__wpdm_base_price", true)
                        ];
                        $new_order_items[] = $newi[0]->ID;
                    }
                }

                if (!empty($new_cart_data)) {
                    self::update([
                        'cart_data' => serialize($new_cart_data),
                        'items' => serialize($new_order_items)
                    ], $order_id);
                    self::UpdateOrderItems($new_cart_data, $order_id);
                    $items = self::GetOrderItems($order_id);
                }
            }

            $order->title = $order->title ? $order->title : sprintf(__('Order # %s', 'wpdm-premium-packages'), $order_id);

            // Calculate discounts for colspan
            $colspan = 6;
            $coupon_discount = $role_discount = 0;
            foreach ($items as $item) {
                $coupon_discount += (float) ($item['coupon_discount'] ?? 0);
                $role_discount += (float) ($item['role_discount'] ?? 0);
            }
            if ($coupon_discount == 0) {
                $colspan--;
            }
            if ($role_discount == 0) {
                $colspan--;
            }
            if ($order->order_status !== 'Completed') {
                $colspan--;
            }

            $o = $orderObj;
            $extbtns = "";
            $extbtns = apply_filters("wpdmpp_order_details_frontend", $extbtns, $order);

            include wpdm_tpl_path('partials/user-order-details.php', WPDMPP_TPL_DIR);
        } else {
            \WPDM\__\Messages::error(__('Order does not belong to you!', 'wpdm-premium-packages'));
        }
    }
}
