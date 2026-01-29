<?php
/**
 * Legacy Billing Info Handler
 *
 * Provides backward compatibility bridge to new BillingInfoService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Customer\BillingInfoService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Customer\BillingInfoService;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('\WPDMPP\Libs\BillingInfo')):

    class BillingInfo
    {
        /**
         * Get the new BillingInfoService instance
         *
         * @return BillingInfoService
         */
        public static function service(): BillingInfoService
        {
            return BillingInfoService::getInstance();
        }

        /**
         * Constructor - registers hooks via new service
         *
         * @deprecated 7.0.0 Use BillingInfoService::register()
         */
        function __construct()
        {
            // Delegate registration to new service
            self::service()->register();
        }

        /**
         * Get billing info for a user
         *
         * @deprecated 7.0.0 Use BillingInfoService::getBillingInfo()
         * @param int $user_ID User ID
         * @return array Billing info
         */
        static function get($user_ID)
        {
            return self::service()->getBillingInfo((int) $user_ID);
        }

        /**
         * Render billing fields on frontend dashboard
         *
         * @deprecated 7.0.0 Use BillingInfoService::renderFrontendFields()
         */
        function addFieldsFrontend()
        {
            self::service()->renderFrontendFields();
        }

        /**
         * Render billing fields on admin user profile
         *
         * @deprecated 7.0.0 Use BillingInfoService::renderAdminFields()
         * @param \WP_User $user User object
         */
        function addFields($user)
        {
            self::service()->renderAdminFields($user);
        }

        /**
         * Save billing fields from admin profile
         *
         * @deprecated 7.0.0 Use BillingInfoService::saveAdminFields()
         * @param int $user_id User ID
         */
        function save($user_id)
        {
            self::service()->saveAdminFields((int) $user_id);
        }

        /**
         * Save billing fields from frontend profile
         *
         * @deprecated 7.0.0 Use BillingInfoService::saveFrontendFields()
         */
        function saveFrontend()
        {
            self::service()->saveFrontendFields();
        }

        // =========================================
        // New convenience methods with service fallback
        // =========================================

        /**
         * Save billing info for a user
         *
         * @param int   $userId User ID
         * @param array $data   Billing data
         * @return bool Success status
         */
        public static function saveBillingInfo($userId, $data)
        {
            return self::service()->saveBillingInfo((int) $userId, $data);
        }

        /**
         * Validate billing info completeness
         *
         * @param array $billing Billing data
         * @return array Validation result
         */
        public static function validateBillingInfo($billing)
        {
            return self::service()->validateBillingInfo($billing);
        }

        /**
         * Check if billing info is complete for a user
         *
         * @param int $userId User ID
         * @return bool True if complete
         */
        public static function isComplete($userId)
        {
            return self::service()->isComplete((int) $userId);
        }

        /**
         * Get formatted billing address
         *
         * @param int    $userId    User ID
         * @param string $separator Line separator
         * @return string Formatted address
         */
        public static function getFormattedAddress($userId, $separator = "\n")
        {
            return self::service()->getFormattedAddress((int) $userId, $separator);
        }

        /**
         * Get full billing/shipping data
         *
         * @param int $userId User ID
         * @return array Full data
         */
        public static function getFullBillingData($userId)
        {
            return self::service()->getFullBillingData((int) $userId);
        }

        /**
         * Update specific billing fields
         *
         * @param int   $userId User ID
         * @param array $fields Fields to update
         * @return bool Success status
         */
        public static function updateBillingFields($userId, $fields)
        {
            return self::service()->updateBillingFields((int) $userId, $fields);
        }

        /**
         * Get required billing fields
         *
         * @return array Required field names
         */
        public static function getRequiredFields()
        {
            return self::service()->getRequiredFields();
        }

        /**
         * Get billing field labels
         *
         * @return array Field labels
         */
        public static function getFieldLabels()
        {
            return self::service()->getFieldLabels();
        }
    }

endif;

// Initialize - but only register hooks once via the service
new BillingInfo();
