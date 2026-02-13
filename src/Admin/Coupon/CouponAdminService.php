<?php
/**
 * Coupon Admin Service
 *
 * Handles the Coupon Codes admin page functionality.
 *
 * @package WPDMPP\Admin\Coupon
 * @since 7.0.0
 */

namespace WPDMPP\Admin\Coupon;

use WPDMPP\Admin\HasViews;

defined('ABSPATH') || exit;

class CouponAdminService
{
    use HasViews;

    /**
     * Singleton instance
     *
     * @var CouponAdminService|null
     */
    private static ?CouponAdminService $instance = null;

    /**
     * Get singleton instance
     *
     * @return CouponAdminService
     */
    public static function getInstance(): CouponAdminService
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor
     */
    private function __construct()
    {
    }

    /**
     * Render the coupon codes page
     *
     * @return void
     */
    public function render(): void
    {
        $task = wpdm_query_var('task', 'txt');

        switch ($task) {
            case 'new_coupon':
                $coupon = null;
                $this->includeView('new-coupon', compact('coupon'));
                break;

            case 'edit_coupon':
                $couponEntity = \WPDMPP\Coupon\CouponService::getInstance()->findById(wpdm_query_var('ID', 'int'));
                $coupon = $couponEntity ? (object) $couponEntity->toDatabase() : null;
                $this->includeView('new-coupon', compact('coupon'));
                break;

            default:
                $this->includeView('coupon-codes');
                break;
        }
    }

    /**
     * Include a view template
     *
     * @param string $view View name
     * @param array $data Variables to extract
     * @return void
     */
    private function includeView(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);

        // Try new path first
        $templatePath = __DIR__ . '/views/' . $view . '.php';
        if (file_exists($templatePath)) {
            include $templatePath;
            return;
        }

        // Fallback to old path
        $legacyPath = WPDMPP_BASE_DIR . 'includes/menus/templates/' . $view . '.php';
        if (file_exists($legacyPath)) {
            include $legacyPath;
        }
    }
}
