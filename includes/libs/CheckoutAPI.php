<?php
/**
 * Legacy Checkout REST API
 *
 * Provides backward compatibility bridge to new Api\Endpoints\CheckoutEndpoint.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Api\Endpoints\CheckoutEndpoint instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Api\Endpoints\CheckoutEndpoint;

if (!defined('ABSPATH')) {
    exit;
}

class CheckoutAPI
{
    /**
     * API namespace
     *
     * @deprecated 7.0.0 Use \WPDMPP\Api\RestApi::API_NAMESPACE instead
     */
    const API_NAMESPACE = 'wpdmpp/v1';

    /**
     * Get the new CheckoutEndpoint instance
     *
     * @return CheckoutEndpoint
     */
    public static function endpoint(): CheckoutEndpoint
    {
        static $endpoint = null;
        if ($endpoint === null) {
            $endpoint = new CheckoutEndpoint();
        }
        return $endpoint;
    }

    /**
     * Initialize the REST API
     *
     * @deprecated 7.0.0 Routes are now registered via RestApi::registerRoutes()
     */
    public static function init()
    {
        // Routes are now registered via the new RestApi class
        // This method is kept for backward compatibility but does nothing
        // The new CheckoutEndpoint is registered in src/Api/RestApi.php
    }

    /**
     * Register REST API routes
     *
     * @deprecated 7.0.0 Use CheckoutEndpoint::register()
     */
    public static function registerRoutes()
    {
        // Delegate to new endpoint
        self::endpoint()->register();
    }
}
