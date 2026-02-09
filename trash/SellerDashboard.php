<?php
/**
 * Legacy SellerDashboard Class
 *
 * Provides backward compatibility bridge to new ShortcodeService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Frontend\ShortcodeService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Frontend\ShortcodeService;

class SellerDashboard {

    /**
     * Get the new ShortcodeService instance
     *
     * @return ShortcodeService
     */
    public static function service(): ShortcodeService {
        return ShortcodeService::getInstance();
    }

    /**
     * Constructor - registration is now handled by ShortcodeService
     *
     * @deprecated 7.0.0 Tab registration is handled by ShortcodeService::registerDashboardTabs()
     */
    function __construct() {
        // The ShortcodeService now handles the wpdm_frontend filter
        // This constructor is kept for backward compatibility only
        // Do not add a duplicate filter here
    }

    /**
     * Dashboard tabs filter
     *
     * @deprecated 7.0.0 Use ShortcodeService::registerDashboardTabs()
     * @param array $tabs Existing tabs
     * @return array Modified tabs
     */
    function tabs($tabs) {
        return self::service()->registerDashboardTabs($tabs);
    }
}

// Don't auto-instantiate anymore - ShortcodeService handles registration
// new SellerDashboard();