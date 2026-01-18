<?php
/**
 * Customer Admin Service
 *
 * Handles the Customers admin page functionality.
 *
 * @package WPDMPP\Admin\Customer
 * @since 7.0.0
 */

namespace WPDMPP\Admin\Customer;

use WPDMPP\Admin\HasViews;

defined('ABSPATH') || exit;

class CustomerAdminService
{
    use HasViews;

    /**
     * Singleton instance
     *
     * @var CustomerAdminService|null
     */
    private static ?CustomerAdminService $instance = null;

    /**
     * Get singleton instance
     *
     * @return CustomerAdminService
     */
    public static function getInstance(): CustomerAdminService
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
     * Render the customers page
     *
     * @return void
     */
    public function render(): void
    {
        $tabs = $this->getProfileTabs();
        $tab = wpdm_query_var('view', 'txt');
        $tab = sanitize_key($tab);

        if (isset($tabs[$tab])) {
            $this->includeView('customer-profile', compact('tabs', 'tab'));
        } else {
            $this->includeView('customers');
        }
    }

    /**
     * Get customer profile tabs
     *
     * @return array
     */
    private function getProfileTabs(): array
    {
        $tabs = [
            'profile' => [
                'name' => esc_attr__('Profile', 'wpdm-premium-packages'),
                'callback' => [$this, 'renderCustomerPurchases']
            ]
        ];

        return apply_filters('wpdmpp_customer_profile_admin_tab_content', $tabs);
    }

    /**
     * Render customer purchases tab content
     *
     * @return void
     */
    public function renderCustomerPurchases(): void
    {
        $this->includeView('customer-purchases');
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
