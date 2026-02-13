<?php
/**
 * Legacy User Class
 *
 * Provides backward compatibility bridge to new CustomerService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Customer\CustomerService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Customer\CustomerService;

if (!defined('ABSPATH')) {
    exit;
}

class User
{
    /**
     * Get the new CustomerService instance
     *
     * @return CustomerService|null
     */
    public static function service(): ?CustomerService
    {
        if (class_exists(CustomerService::class)) {
            return CustomerService::getInstance();
        }
        return null;
    }

    /**
     * Check if user is a customer
     *
     * @param int $userId
     * @return bool
     */
    public static function isCustomer($userId = 0): bool
    {
        if (!$userId) {
            $userId = get_current_user_id();
        }

        $service = self::service();
        if ($service) {
            return $service->isCustomer($userId);
        }

        $user = get_userdata($userId);
        return $user && in_array('wpdmpp_customer', (array) $user->roles);
    }

    /**
     * Add customer role to user
     *
     * @param int $userId
     */
    public static function addCustomer($userId): void
    {
        $service = self::service();
        if ($service) {
            $service->addCustomer($userId);
            return;
        }

        $user = get_userdata($userId);
        if ($user) {
            $user->add_role('wpdmpp_customer');
        }
    }

    /**
     * Get total spent by user
     *
     * @param int $userId
     * @return float
     */
    public static function totalSpent($userId): float
    {
        $service = self::service();
        if ($service) {
            return $service->getTotalSpent($userId);
        }

        return (float) get_user_meta($userId, '__wpdmpp_total_spent', true);
    }

    /**
     * Get customer orders
     *
     * @param int  $userId
     * @param bool $completedOnly
     * @return array
     */
    public static function getOrders($userId, $completedOnly = false): array
    {
        $service = self::service();
        if ($service) {
            return $service->getCustomerOrders($userId, $completedOnly);
        }

        return [];
    }

    /**
     * Get purchased items for user
     *
     * @param int $userId
     * @return array
     */
    public static function getPurchasedItems($userId): array
    {
        $service = self::service();
        if ($service) {
            return $service->getPurchasedItems($userId);
        }

        return [];
    }
}
