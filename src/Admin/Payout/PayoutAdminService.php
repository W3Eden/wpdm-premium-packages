<?php
/**
 * Payout Admin Service
 *
 * Handles the Payouts admin page functionality.
 *
 * @package WPDMPP\Admin\Payout
 * @since 7.0.0
 */

namespace WPDMPP\Admin\Payout;

use WPDMPP\Admin\HasViews;

defined('ABSPATH') || exit;

class PayoutAdminService
{
    use HasViews;

    /**
     * Singleton instance
     *
     * @var PayoutAdminService|null
     */
    private static ?PayoutAdminService $instance = null;

    /**
     * Get singleton instance
     *
     * @return PayoutAdminService
     */
    public static function getInstance(): PayoutAdminService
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
     * Render the payouts page
     *
     * @return void
     */
    public function render(): void
    {
        $this->includeView('payouts');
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
