<?php
/**
 * Abandoned Order Recovery (Legacy Bridge)
 *
 * This class provides backward compatibility with legacy code.
 * All functionality has been migrated to WPDMPP\Order\AbandonedOrderService.
 *
 * @package WPDMPP\Libs
 * @since 4.0.0
 * @deprecated 7.0.0 Use WPDMPP\Order\AbandonedOrderService instead
 */

namespace WPDMPP\Libs;

use WPDM\__\Email;
use WPDM\__\Session;
use WPDMPP\Order\AbandonedOrderService;

class AbandonedOrderRecovery {

    /**
     * Get the new service instance
     *
     * @return AbandonedOrderService|null
     */
    public static function service(): ?AbandonedOrderService {
        if (class_exists('\WPDMPP\Order\AbandonedOrderService')) {
            return AbandonedOrderService::instance();
        }
        return null;
    }

    /**
     * Constructor
     */
    public function __construct() {
        // Delegate to new service if available
        $service = self::service();
        if ($service) {
            $service->register();
            return;
        }

        // Fallback to legacy implementation
        add_action('init', [$this, 'processACR']);
    }

    /**
     * Process abandoned cart recovery
     *
     * @deprecated 7.0.0 Use AbandonedOrderService::handleRecoveryRequest()
     */
    public function processACR() {
        $service = self::service();
        if ($service) {
            $service->handleRecoveryRequest();
            return;
        }

        // Fallback to legacy implementation
        if (substr_count($_SERVER['REQUEST_URI'], '/acr/')) {
            $this->reLoadCart();
        }

        if (wpdm_query_var('acre')) {
            $this->abandonedOrderQueue();
            $this->abandonedOrderRecovery();
            wp_die('Done!');
        }
    }

    /**
     * Process recovery emails
     *
     * @deprecated 7.0.0 Use AbandonedOrderService::sendRecoveryEmails()
     */
    public function abandonedOrderRecovery() {
        $service = self::service();
        if ($service) {
            return $service->sendRecoveryEmails();
        }

        // Legacy implementation kept for backwards compatibility
        if (wpdm_query_var('acre_key') !== WPDM()->cronJob->cronKey()) {
            return;
        }

        global $wpdb;

        $acre_count = get_wpdmpp_option('acre_count', 0, 'int');
        $acre_interval = get_wpdmpp_option('acre_interval');
        $acre_interval = explode(',', $acre_interval);
        $acre_interval = array_map('trim', $acre_interval);
        $email_processed = 0;

        for ($i = 1; $i < $acre_count; $i++) {
            $acre_interval[$i] = isset($acre_interval[$i]) ? $acre_interval[$i] : $acre_interval[0] * ($i + 1);
        }

        foreach ($acre_interval as $_stage => $interval) {
            $date = wp_date('Ymd', strtotime("-{$interval} days"));
            $today = wp_date('Ymd');
            $stage = $_stage + 1;

            $abandoned_orders = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ahm_acr_emails WHERE `stage` = %d AND `email_date` = %s AND sent = 0",
                $stage,
                $today
            ));

            foreach ($abandoned_orders as $abandoned_order) {
                $order = new Order($abandoned_order->order_id);
                $activity_log = (array) json_decode($abandoned_order->activity_log);

                if ($order->order_status === 'Completed') {
                    $order_url = admin_url("/edit.php?post_type=wpdmpro&page=orders&task=vieworder&id={$abandoned_order->order_id}");
                    $params = [
                        'name' => $abandoned_order->name,
                        'order_date' => wp_date(get_option('date_format'), strtotime($abandoned_order->order_date)),
                        'orderid' => $abandoned_order->order_id,
                        'items' => Order::itemsTable($abandoned_order->order_id),
                        'order_url' => $order_url,
                    ];
                    Email::send('recovered-order-confirmation', $params);
                    $activity_log[time()] = [
                        'msg' => __('Congratulation! Customer completed the payment', WPDMPP_TEXT_DOMAIN),
                        'time' => wp_date(get_option('date_format'), strtotime($abandoned_order->order_date)),
                    ];
                    $wpdb->update("{$wpdb->prefix}ahm_acr_emails", [
                        'activity_log' => json_encode($activity_log),
                        'sent' => 1,
                    ], ['ID' => $abandoned_order->ID]);
                } else {
                    $checkout_url = home_url("/acr/{$abandoned_order->order_id}/");
                    $params = [
                        'name' => $abandoned_order->name,
                        'to_email' => $abandoned_order->email,
                        'order_date' => wp_date(get_option('date_format'), strtotime($abandoned_order->order_date)),
                        'orderid' => $abandoned_order->order_id,
                        'items' => Order::itemsTable($abandoned_order->order_id),
                        'checkout_url' => $checkout_url,
                    ];
                    Email::send("order-recovery-email-{$stage}", $params);
                    $activity_log[time()] = [
                        'msg' => sprintf(__('Step #%s email sent successfully', WPDMPP_TEXT_DOMAIN), $stage),
                        'time' => time(),
                    ];
                    $wpdb->update("{$wpdb->prefix}ahm_acr_emails", [
                        'sent' => 1,
                        'activity_log' => json_encode($activity_log),
                    ], ['ID' => $abandoned_order->ID]);
                    $email_processed++;
                    if ($email_processed % 10 === 0) {
                        sleep(1);
                    }
                }
            }
        }
    }

    /**
     * Queue abandoned orders for recovery
     *
     * @deprecated 7.0.0 Use AbandonedOrderService::processQueue()
     */
    public function abandonedOrderQueue() {
        $service = self::service();
        if ($service) {
            return $service->processQueue();
        }

        // Legacy implementation kept for backwards compatibility
        if (wpdm_query_var('acrq_key') !== WPDM()->cronJob->cronKey()) {
            return;
        }

        global $wpdb;

        $acre_count = get_wpdmpp_option('acre_count', 0, 'int');
        $acre_interval = get_wpdmpp_option('acre_interval');
        $acre_interval = explode(',', $acre_interval);
        $acre_interval = array_map('trim', $acre_interval);

        if ($acre_count <= 0) {
            return;
        }

        $date = time() - 90000;
        $abandoned_orders = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE date >= %d AND order_status = 'Processing' ORDER BY `date` DESC",
            $date
        ));

        foreach ($abandoned_orders as $abandoned_order) {
            $billing = maybe_unserialize($abandoned_order->billing_info);
            $email = wpdm_valueof($billing, 'order_email');
            $name = wpdm_valueof($billing, 'first_name');

            if (!is_email($email)) {
                $user = (int) $abandoned_order->uid > 0 ? get_user_by('id', $abandoned_order->uid) : false;
                if ($user) {
                    $email = $user->user_email;
                    $name = $user->display_name;
                }
            }

            $order_date = wp_date('Ymd', $abandoned_order->date);

            if ($email) {
                foreach ($acre_interval as $_stage => $days) {
                    $email_date = wp_date('Ymd', strtotime("+{$days} days"));
                    $stage = $_stage + 1;
                    $wpdb->query($wpdb->prepare(
                        "INSERT IGNORE INTO {$wpdb->prefix}ahm_acr_emails SET order_id = %s, user_id = %d, `name` = %s, email = %s, order_date = %s, stage = %d, email_date = %s, activity_log = '[]', sent = 0",
                        $abandoned_order->order_id,
                        $abandoned_order->uid,
                        $name,
                        $email,
                        $order_date,
                        $stage,
                        $email_date
                    ));
                }
            }
        }
    }

    /**
     * Reload cart from recovery link
     *
     * @deprecated 7.0.0 Use AbandonedOrderService::reloadCartFromRecoveryLink()
     */
    public function reLoadCart() {
        $service = self::service();
        if ($service) {
            $service->reloadCartFromRecoveryLink();
            return;
        }

        // Legacy implementation
        preg_match('/WPDM[A-Z0-9]+/', $_SERVER['REQUEST_URI'], $matches);
        $order_id = $matches[0];
        $order = new Order($order_id);
        Session::set('orderid', $order_id);
        wpdmpp_update_cart_data($order->cart_data);
        wp_safe_redirect(wpdmpp_cart_url());
        exit;
    }

    // =========================================================================
    // New convenience methods that delegate to AbandonedOrderService
    // =========================================================================

    /**
     * Get recovery statistics
     *
     * @return array
     */
    public static function getStatistics(): array {
        $service = self::service();
        return $service ? $service->getStatistics() : [];
    }

    /**
     * Get pending recovery emails count
     *
     * @return int
     */
    public static function getPendingCount(): int {
        $service = self::service();
        return $service ? $service->getPendingCount() : 0;
    }

    /**
     * Check if recovery is enabled
     *
     * @return bool
     */
    public static function isEnabled(): bool {
        $service = self::service();
        return $service ? $service->isEnabled() : false;
    }

    /**
     * Get recovery URL for an order
     *
     * @param string $orderId Order ID
     * @return string
     */
    public static function getRecoveryUrl(string $orderId): string {
        $service = self::service();
        return $service ? $service->getRecoveryUrl($orderId) : home_url("/acr/{$orderId}/");
    }

    /**
     * Cancel pending recovery emails for an order
     *
     * @param string $orderId Order ID
     * @return int Number of cancelled emails
     */
    public static function cancelPendingEmails(string $orderId): int {
        $service = self::service();
        return $service ? $service->cancelPendingEmails($orderId) : 0;
    }

    /**
     * Cleanup old recovery records
     *
     * @param int $olderThanDays Days threshold
     * @return int Number of deleted records
     */
    public static function cleanup(int $olderThanDays = 90): int {
        $service = self::service();
        return $service ? $service->cleanup($olderThanDays) : 0;
    }
}

new AbandonedOrderRecovery();
