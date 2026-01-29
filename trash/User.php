<?php
/**
 * Legacy User/Customer Class
 *
 * This class provides backward compatibility with the legacy User/Customer API.
 * New code should use WPDMPP\Customer\CustomerService instead.
 *
 * @package WPDMPP\Libs
 * @since 2.0.0
 * @deprecated 7.0.0 Use WPDMPP\Customer\CustomerService
 */

namespace WPDMPP\Libs;

use WPDMPP\Product;
use WPDMPP\Customer\CustomerService;
use WPDMPP\Customer\Customer;

class User
{
    function __construct()
    {
    }

    /**
     * Get the CustomerService instance
     *
     * @return CustomerService
     */
    public static function service(): CustomerService
    {
        return CustomerService::getInstance();
    }

    static function addCustomer($userID)
    {
        if(!$userID) return 0;
        $user = is_object($userID) ? $userID : get_user_by('id', $userID);
        if (is_object($user) && get_class($user) == 'WP_User' && !in_array('wpdmpp_customer', $user->roles)) {
            $user->add_role('wpdmpp_customer');
        }
    }

    static function removeCustomer($userID = null)
    {
        $current_user = wp_get_current_user();
        $userID = $userID ? $userID : $current_user;
        $user = is_object($userID) ? $userID : get_user_by('id', $userID);
        if (is_object($user) && get_class($user) == 'WP_User' && in_array('wpdmpp_customer', $user->roles)) {
            $user->remove_role('wpdmpp_customer');
        }
    }

    static function calculateSpent($userID = null)
    {
        global $wpdb;
        $userID = $userID ? absint( $userID ) : get_current_user_id();
        if(!$userID) return 0;

        // Single optimized query with prepared statements
        $totals = $wpdb->get_row( $wpdb->prepare(
            "SELECT
                (SELECT COALESCE(SUM(total), 0) FROM {$wpdb->prefix}ahm_orders WHERE uid = %d AND order_status = 'Completed') AS order_total,
                (SELECT COALESCE(SUM(r.total), 0) FROM {$wpdb->prefix}ahm_orders o
                 INNER JOIN {$wpdb->prefix}ahm_order_renews r ON o.order_id = r.order_id
                 WHERE o.uid = %d) AS renew_total",
            $userID, $userID
        ) );

        $total = ( $totals->order_total ?? 0 ) + ( $totals->renew_total ?? 0 );
        update_user_meta($userID, '__wpdmpp_total_spent', $total);
        return $total;
    }

    static function totalSpent($userID = null)
    {
        $total = get_user_meta($userID, '__wpdmpp_total_spent', true);
        if(!$total)
            return self::calculateSpent($userID);
        return $total;
    }

    static function processActiveRoles($userID)
    {
        if(!$userID) return 0;

        $items = Order::getPurchasedItems($userID);

        foreach ($items as $item) {
            if($item->order_status !== 'Completed') {
                $product = new Product($item->pid);
                $product->removeRole($item->cid);
            }
        }
        foreach ($items as $item) {
            if($item->order_status === 'Completed') {
                $product = new Product($item->pid);
                $product->assignRole($item->cid);
            }
        }
    }

    // =========================================================================
    // LEGACY BRIDGE METHODS (v7.0.0+)
    // =========================================================================

    /**
     * Get customer entity using new service
     *
     * @param int $userId User ID
     * @return Customer|null
     */
    public static function getCustomerNew(int $userId): ?Customer
    {
        return self::service()->getCustomer($userId);
    }

    /**
     * Get customer by email using new service
     *
     * @param string $email Email address
     * @return Customer|null
     */
    public static function getCustomerByEmailNew(string $email): ?Customer
    {
        return self::service()->getCustomerByEmail($email);
    }

    /**
     * Get all customers using new service
     *
     * @param array $args Query arguments
     * @return Customer[]
     */
    public static function getCustomersNew(array $args = []): array
    {
        return self::service()->getCustomers($args);
    }

    /**
     * Get paginated customers using new service
     *
     * @param int   $page    Page number
     * @param int   $perPage Items per page
     * @param array $args    Additional arguments
     * @return array
     */
    public static function getCustomersPaginatedNew(int $page = 1, int $perPage = 20, array $args = []): array
    {
        return self::service()->getCustomersPaginated($page, $perPage, $args);
    }

    /**
     * Search customers using new service
     *
     * @param string $search Search term
     * @param array  $args   Additional arguments
     * @return Customer[]
     */
    public static function searchCustomersNew(string $search, array $args = []): array
    {
        return self::service()->searchCustomers($search, $args);
    }

    /**
     * Count customers using new service
     *
     * @param array $args Query arguments
     * @return int
     */
    public static function countCustomersNew(array $args = []): int
    {
        return self::service()->countCustomers($args);
    }

    /**
     * Check if user is customer using new service
     *
     * @param int $userId User ID
     * @return bool
     */
    public static function isCustomerNew(int $userId): bool
    {
        return self::service()->isCustomer($userId);
    }

    /**
     * Add customer role using new service
     *
     * @param int $userId User ID
     * @return bool
     */
    public static function addCustomerNew(int $userId): bool
    {
        return self::service()->addCustomer($userId);
    }

    /**
     * Remove customer role using new service
     *
     * @param int $userId User ID
     * @return bool
     */
    public static function removeCustomerNew(int $userId): bool
    {
        return self::service()->removeCustomer($userId);
    }

    /**
     * Get total spent using new service
     *
     * @param int $userId User ID
     * @return float
     */
    public static function totalSpentNew(int $userId): float
    {
        return self::service()->getTotalSpent($userId);
    }

    /**
     * Calculate and update total spent using new service
     *
     * @param int $userId User ID
     * @return float
     */
    public static function calculateSpentNew(int $userId): float
    {
        return self::service()->calculateTotalSpent($userId);
    }

    /**
     * Process active roles using new service
     *
     * @param int $userId User ID
     * @return bool
     */
    public static function processActiveRolesNew(int $userId): bool
    {
        return self::service()->processActiveRoles($userId);
    }

    /**
     * Get customer orders using new service
     *
     * @param int  $userId        User ID
     * @param bool $completedOnly Only completed orders
     * @return array
     */
    public static function getOrdersNew(int $userId, bool $completedOnly = false): array
    {
        return self::service()->getCustomerOrders($userId, $completedOnly);
    }

    /**
     * Get purchased items using new service
     *
     * @param int $userId User ID
     * @return array
     */
    public static function getPurchasedItemsNew(int $userId): array
    {
        return self::service()->getPurchasedItems($userId);
    }

    /**
     * Get top customers using new service
     *
     * @param int $limit Number of customers
     * @return Customer[]
     */
    public static function getTopCustomersNew(int $limit = 10): array
    {
        return self::service()->getTopCustomers($limit);
    }

    /**
     * Get recent customers using new service
     *
     * @param int $limit Number of customers
     * @return Customer[]
     */
    public static function getRecentCustomersNew(int $limit = 10): array
    {
        return self::service()->getRecentCustomers($limit);
    }

    /**
     * Get customer statistics using new service
     *
     * @return array
     */
    public static function getStatisticsNew(): array
    {
        return self::service()->getStatistics();
    }

    /**
     * Get customer profile using new service
     *
     * @param int $userId User ID
     * @return array|null
     */
    public static function getProfileNew(int $userId): ?array
    {
        return self::service()->getCustomerProfile($userId);
    }

    /**
     * Get customer info from order using new service
     *
     * @param string $orderId Order ID
     * @return array
     */
    public static function getCustomerInfoFromOrderNew(string $orderId): array
    {
        return self::service()->getCustomerInfoFromOrder($orderId);
    }

    /**
     * Update last login using new service
     *
     * @param int $userId User ID
     * @return bool
     */
    public static function updateLastLoginNew(int $userId): bool
    {
        return self::service()->updateLastLogin($userId);
    }

    /**
     * Sync customer roles (bulk) using new service
     *
     * @return int Number of users updated
     */
    public static function syncCustomerRolesNew(): int
    {
        return self::service()->syncCustomerRoles();
    }

    /**
     * Recalculate all totals (bulk) using new service
     *
     * @return int Number of customers updated
     */
    public static function recalculateAllTotalsNew(): int
    {
        return self::service()->recalculateAllTotalSpent();
    }
}

