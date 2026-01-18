<?php
/**
 * Order Admin Service
 *
 * Handles the Orders admin page functionality.
 *
 * @package WPDMPP\Admin\Order
 * @since 7.0.0
 */

namespace WPDMPP\Admin\Order;

use WPDMPP\Admin\HasViews;

defined('ABSPATH') || exit;

class OrderAdminService
{
    use HasViews;

    /**
     * Singleton instance
     *
     * @var OrderAdminService|null
     */
    private static ?OrderAdminService $instance = null;

    /**
     * Get singleton instance
     *
     * @return OrderAdminService
     */
    public static function getInstance(): OrderAdminService
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor
     */
    private function __construct()
    {
    }

    /**
     * Render the orders page
     *
     * Handles listing, viewing, and managing orders.
     *
     * @return void
     */
    public function render(): void
    {
        if (!current_user_can(WPDM_MENU_ACCESS_CAP)) {
            return;
        }

        global $wpdb;

        $orderObj = new \WPDMPP\Libs\Order();
        $l = 15;
        $currency_sign = wpdmpp_currency_sign();
        $p = wpdm_query_var('paged', 'int');
        $p = $p > 0 ? $p : 1;
        $s = ($p - 1) * $l;
        $order_id = isset($_GET['id']) && is_array($_GET['id']) ? wpdm_sanitize_array($_GET['id']) : wpdm_query_var('id', 'txt');
        $msg = '';

        // Handle delete single order
        if (isset($_GET['task']) && $_GET['task'] == 'delete_order' && wp_verify_nonce(wpdm_query_var('_wpnonce'), 'wpdmpp_delete_order')) {
            $order_id = wpdm_query_var('id', 'txt');
            $ret = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s", $order_id));

            if ($ret) {
                $ret = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s", $order_id));
                if ($ret) {
                    $msg = __("Order ($order_id) is deleted successfully", "wpdm-premium-packages");
                }
            }
        }
        // Handle bulk delete
        elseif (isset($_GET['delete_confirm']) && $_GET['delete_confirm'] == 1 && wp_verify_nonce(wpdm_query_var('_wpnonce'), 'wpdmpp_bulk_delete_orders')) {
            $order_ids = isset($_GET['id']) && is_array($_GET['id']) ? $_GET['id'] : array();
            if (!empty($order_ids)) {
                $msg = "Selected orders are deleted";
                foreach ($order_ids as $key => $oid) {
                    $oid = sanitize_text_field($oid);
                    $ret = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s", $oid));
                    if ($ret) {
                        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s", $oid));
                    }
                }
            }
        }
        // Handle delete by payment status
        elseif (isset($_GET['delete_all_by_payment_sts']) && $_GET['delete_all_by_payment_sts'] != "" && wp_verify_nonce(wpdm_query_var('_wpnonce'), 'wpdmpp_delete_by_status')) {
            $payment_status = sanitize_text_field($_GET['delete_all_by_payment_sts']);

            $order_ids = $wpdb->get_results(
                $wpdb->prepare("SELECT order_id FROM {$wpdb->prefix}ahm_orders WHERE payment_status = %s", $payment_status),
                ARRAY_A
            );
            if ($order_ids) {
                foreach ($order_ids as $row) {
                    $oid = $row['order_id'];
                    $ret = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s", $oid));
                    if ($ret) {
                        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s", $oid));
                    }
                }
                $msg = sprintf(__("All orders with payment status <b>%s</b> are deleted", "wpdm-premium-packages"), $payment_status);
            }
        }

        // Include the orders template
        $this->includeView('orders', compact('orderObj', 'l', 'currency_sign', 'p', 's', 'order_id', 'msg'));
    }

    /**
     * Include a view template
     *
     * @param string $view View name
     * @param array $data Variables to extract
     * @return void
     */
    private function includeView(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);

        // Try new path first
        $templatePath = __DIR__ . '/views/' . $view . '.php';
        if (file_exists($templatePath)) {
            include $templatePath;
            return;
        }

        // Fallback to old path
        $legacyPath = WPDMPP_BASE_DIR . 'includes/menus/templates/orders/' . $view . '.php';
        if (file_exists($legacyPath)) {
            include $legacyPath;
        }
    }
}
