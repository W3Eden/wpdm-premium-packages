<?php
/**
 * Legacy Abandoned Order Recovery Class
 *
 * Provides backward compatibility bridge to new AbandonedOrderService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Order\AbandonedOrderService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Order\AbandonedOrderService;

if (!defined('ABSPATH')) {
    exit;
}

class AbandonedOrderRecovery
{
    /**
     * Constructor - registers hooks
     */
    public function __construct()
    {
        add_action('init', [$this, 'handleRecoveryLink']);
    }

    /**
     * Get the new AbandonedOrderService instance
     *
     * @return AbandonedOrderService|null
     */
    public static function service(): ?AbandonedOrderService
    {
        if (class_exists(AbandonedOrderService::class)) {
            return AbandonedOrderService::instance();
        }
        return null;
    }

    /**
     * Check if recovery is enabled
     *
     * @return bool
     */
    public static function isEnabled(): bool
    {
        $service = self::service();
        if ($service) {
            return $service->isEnabled();
        }

        $count = (int) get_wpdmpp_option('acre_count', 0);
        return $count > 0;
    }

    /**
     * Handle recovery link click
     */
    public function handleRecoveryLink(): void
    {
        $orderId = wpdm_query_var('wpdmpp_recover', 'txt');
        if (!$orderId) {
            return;
        }

        $service = self::service();
        if ($service) {
            // Service will handle cart restoration and redirect
            $service->handleRecoveryLink($orderId);
            return;
        }

        // Fallback: redirect to cart page
        wp_redirect(wpdmpp_cart_page());
        exit;
    }

    /**
     * Process abandoned orders queue
     *
     * @return int Number of orders queued
     */
    public static function processQueue(): int
    {
        $service = self::service();
        if ($service) {
            return $service->processQueue();
        }

        return 0;
    }

    /**
     * Send recovery emails
     *
     * @return int Number of emails sent
     */
    public static function sendRecoveryEmails(): int
    {
        $service = self::service();
        if ($service) {
            return $service->sendRecoveryEmails();
        }

        return 0;
    }

    /**
     * Get recovery statistics
     *
     * @return array
     */
    public static function getStatistics(): array
    {
        $service = self::service();
        if ($service) {
            return $service->getStatistics();
        }

        return [
            'total_queued' => 0,
            'emails_sent' => 0,
            'pending' => 0,
            'orders_recovered' => 0,
            'recovery_rate' => 0,
        ];
    }

    /**
     * Get pending recovery emails count
     *
     * @return int
     */
    public static function getPendingCount(): int
    {
        $service = self::service();
        if ($service) {
            return $service->getPendingCount();
        }

        return 0;
    }

    /**
     * Generate recovery URL for order
     *
     * @param string $orderId
     * @return string
     */
    public static function getRecoveryUrl($orderId): string
    {
        $service = self::service();
        if ($service) {
            return $service->getRecoveryUrl($orderId);
        }

        return add_query_arg('wpdmpp_recover', $orderId, home_url('/'));
    }

    /**
     * Cancel pending emails for order
     *
     * @param string $orderId
     * @return int Number of emails cancelled
     */
    public static function cancelPendingEmails($orderId): int
    {
        $service = self::service();
        if ($service) {
            return $service->cancelPendingEmails($orderId);
        }

        return 0;
    }

    /**
     * Cleanup old recovery records
     *
     * @param int $days
     * @return int Number of records deleted
     */
    public static function cleanup($days = 90): int
    {
        $service = self::service();
        if ($service) {
            return $service->cleanup($days);
        }

        return 0;
    }
}

// Initialize
new AbandonedOrderRecovery();
