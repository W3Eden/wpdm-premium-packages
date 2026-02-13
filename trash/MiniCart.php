<?php
/**
 * Legacy Mini Cart Frontend Handler
 *
 * Provides backward compatibility bridge to new MiniCartService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Cart\MiniCart\MiniCartService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Cart\MiniCart\MiniCartService;

if (!defined('ABSPATH')) {
    exit;
}

class MiniCart {

    /**
     * Get the new MiniCartService instance
     *
     * @return MiniCartService
     */
    public static function service(): MiniCartService {
        return MiniCartService::getInstance();
    }

    /**
     * Initialize mini cart
     *
     * @deprecated 7.0.0 Use MiniCartService::register()
     */
    public static function init() {
        self::service()->register();
    }

    /**
     * Check if mini cart is enabled
     *
     * @deprecated 7.0.0 Use MiniCartService::isEnabled()
     * @return bool
     */
    public static function isEnabled() {
        return self::service()->isEnabled();
    }

    /**
     * Get current settings
     *
     * @deprecated 7.0.0 Use MiniCartService::getSettings()
     * @return array
     */
    public static function getSettings() {
        return self::service()->getSettings();
    }

    /**
     * Enqueue mini cart assets
     *
     * @deprecated 7.0.0 Use MiniCartService::enqueueAssets()
     */
    public static function enqueueAssets() {
        self::service()->enqueueAssets();
    }

    /**
     * Render auto-injected mini cart
     *
     * @deprecated 7.0.0 Use MiniCartService::renderAutoInject()
     */
    public static function renderAutoInject() {
        self::service()->renderAutoInject();
    }

    /**
     * Shortcode handler
     *
     * @deprecated 7.0.0 Use MiniCartService::shortcode()
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public static function shortcode($atts = []) {
        return self::service()->shortcode($atts);
    }

    /**
     * Render mini cart HTML
     *
     * @deprecated 7.0.0 Use MiniCartService::render()
     * @param array $args Render arguments
     * @return string HTML
     */
    public static function render($args = []) {
        return self::service()->render($args);
    }

    /**
     * Render shortcode (static alias)
     *
     * @deprecated 7.0.0 Use MiniCartService::renderShortcode()
     * @param array $atts Shortcode attributes
     * @return string HTML
     */
    public static function renderShortcode($atts = []) {
        return self::service()->shortcode($atts);
    }

    /**
     * Get cart icon SVG
     *
     * @deprecated 7.0.0 Use MiniCartService::getIcon()
     * @param string $style Icon style (cart, bag, basket)
     * @return string SVG HTML
     */
    public static function getIcon($style = 'cart') {
        return self::service()->getIcon($style);
    }
}

// Initialize via new service
add_action('init', [MiniCart::class, 'init']);
