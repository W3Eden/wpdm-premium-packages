<?php
/**
 * Legacy Mini Cart REST API
 *
 * Provides backward compatibility bridge to new MiniCartService and CartEndpoint.
 * Most cart endpoints are now handled by CartEndpoint.php.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Cart\MiniCart\MiniCartService and \WPDMPP\Api\Endpoints\CartEndpoint instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Cart\MiniCart\MiniCartService;

if (!defined('ABSPATH')) {
    exit;
}

class MiniCartAPI {

    /**
     * API namespace
     */
    const API_NAMESPACE = 'wpdmpp/v1';

    /**
     * Get the new MiniCartService instance
     *
     * @return MiniCartService
     */
    public static function service(): MiniCartService {
        return MiniCartService::getInstance();
    }

    /**
     * Initialize the REST API
     *
     * @deprecated 7.0.0 Cart endpoints are now in CartEndpoint.php
     */
    public static function init() {
        // Settings endpoints are still registered here for backward compatibility
        // Cart CRUD endpoints are now handled by CartEndpoint.php
        add_action('rest_api_init', [self::class, 'registerSettingsRoutes']);
    }

    /**
     * Register settings routes only
     *
     * @deprecated 7.0.0 Cart CRUD routes moved to CartEndpoint.php
     */
    public static function registerSettingsRoutes() {
        // Get mini cart settings (for admin)
        register_rest_route(self::API_NAMESPACE, '/mini-cart/settings', [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [self::class, 'getSettings'],
            'permission_callback' => [self::class, 'checkAdminPermission'],
        ]);

        // Update mini cart settings (for admin)
        register_rest_route(self::API_NAMESPACE, '/mini-cart/settings', [
            'methods' => \WP_REST_Server::EDITABLE,
            'callback' => [self::class, 'updateSettings'],
            'permission_callback' => [self::class, 'checkAdminPermission'],
        ]);
    }

    /**
     * Check if user has admin permission
     *
     * @return bool
     */
    public static function checkAdminPermission(): bool {
        return current_user_can('manage_options');
    }

    /**
     * Get mini cart settings
     *
     * @deprecated 7.0.0 Use MiniCartService::getSettings()
     * @return \WP_REST_Response
     */
    public static function getSettings(): \WP_REST_Response {
        $settings = self::service()->getSettings();

        return new \WP_REST_Response([
            'success' => true,
            'data' => $settings,
        ], 200);
    }

    /**
     * Update mini cart settings
     *
     * @deprecated 7.0.0 Use MiniCartService::saveSettings()
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function updateSettings(\WP_REST_Request $request): \WP_REST_Response {
        $settings = $request->get_json_params();

        $result = self::service()->saveSettings($settings);

        return new \WP_REST_Response([
            'success' => $result,
            'message' => $result ? __('Settings saved.', 'wpdm-premium-packages') : __('Failed to save settings.', 'wpdm-premium-packages'),
            'data' => self::service()->getSettings(),
        ], $result ? 200 : 500);
    }

    /**
     * Get default mini cart settings
     *
     * @deprecated 7.0.0 Use MiniCartService::getDefaultSettings()
     * @return array
     */
    public static function getDefaultSettings(): array {
        return self::service()->getDefaultSettings();
    }
}

// Initialize the API (settings endpoints only)
MiniCartAPI::init();
