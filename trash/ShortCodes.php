<?php
/**
 * Legacy ShortCodes Class
 *
 * Provides backward compatibility bridge to new ShortcodeService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Frontend\ShortcodeService instead
 */

namespace WPDMPP\Libs;

use WPDM\__\__;
use WPDM\__\Session;
use WPDM\__\Template;
use WPDMPP\Frontend\ShortcodeService;
use WPDMPP\Libs\Product;

if (!defined('ABSPATH')) die();

class ShortCodes {

    /**
     * Get the new ShortcodeService instance
     *
     * @return ShortcodeService
     */
    public static function service(): ShortcodeService {
        return ShortcodeService::getInstance();
    }

    /**
     * Constructor - delegates to ShortcodeService
     */
    function __construct() {
        // Delegate registration to new service
        self::service()->register();
    }

    /**
     * Seller dashboard shortcode
     *
     * @deprecated 7.0.0 Use ShortcodeService::sellerDashboard()
     * @return string
     */
    function sellerDashboard() {
        return self::service()->sellerDashboard();
    }

    /**
     * Earnings shortcode
     *
     * @deprecated 7.0.0 Use ShortcodeService::earnings()
     * @return string
     */
    function earnings() {
        return self::service()->earnings();
    }

    /**
     * User purchases shortcode
     *
     * @deprecated 7.0.0 Use ShortcodeService::userPurchases()
     * @return string
     */
    function userPurchases() {
        return self::service()->userPurchases();
    }

    /**
     * Guest orders shortcode
     *
     * @deprecated 7.0.0 Use ShortcodeService::guestOrders()
     * @return string
     */
    function guestOrders() {
        return self::service()->guestOrders();
    }

    /**
     * Buy now HTML shortcode
     *
     * @deprecated 7.0.0 Use ShortcodeService::buyNow()
     * @param array $params Shortcode attributes
     * @return string
     */
    function buyNowHTML($params = []) {
        return self::service()->buyNow($params);
    }

    /**
     * Pay link shortcode
     *
     * @deprecated 7.0.0 Use ShortcodeService::payLink()
     * @param array $params Shortcode attributes
     * @return string
     */
    function payLink($params = []) {
        return self::service()->payLink($params);
    }
}
