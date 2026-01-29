<?php
/**
 * Dashboard Widgets (Legacy Bridge)
 *
 * This class bridges the legacy dashboard widgets to the new PSR-4 architecture.
 * It delegates to WPDMPP\Admin\Dashboard\DashboardService when available.
 *
 * @package WPDMPP\Libs
 * @since 5.0.0
 * @updated 7.0.0 - Added bridge to new DashboardService
 */
namespace WPDMPP\Libs;

use WPDM\__\Session;
use WPDMPP\Admin\Dashboard\DashboardService;

if (!defined('ABSPATH')) {
    exit;
}

class DashboardWidgets
{
    /**
     * DashboardService instance
     *
     * @var DashboardService|null
     */
    private static ?DashboardService $service = null;

    /**
     * Whether to use the new service
     *
     * @var bool
     */
    private bool $useNewService = false;

    /**
     * Constructor
     */
    function __construct()
    {
        // Check if new service is available
        $this->useNewService = class_exists('\WPDMPP\Admin\Dashboard\DashboardService');

        if ($this->useNewService) {
            // Use the new DashboardService for registration
            add_action('init', [$this, 'initNewService'], 20);
        } else {
            // Fallback to legacy registration
            add_action('wp_dashboard_setup', [$this, 'addDashboardWidget']);
        }

        // Always register legacy AJAX handlers for backwards compatibility
        add_action('wp_ajax_loadSalesOverview', [$this, 'loadSalesOverview']);
        add_action('wp_ajax_loadLatestOrders', [$this, 'loadLatestOrders']);
        add_action('wp_ajax_loadRecentSales', [$this, 'loadRecentSales']);
        add_action('wp_ajax_loadTopSales', [$this, 'loadTopSales']);
    }

    /**
     * Initialize the new DashboardService
     *
     * @return void
     */
    public function initNewService(): void
    {
        if ($this->useNewService) {
            self::$service = DashboardService::getInstance();
            self::$service->register();
        }
    }

    /**
     * Get the DashboardService instance
     *
     * @return DashboardService|null
     */
    public static function service(): ?DashboardService
    {
        if (self::$service === null && class_exists('\WPDMPP\Admin\Dashboard\DashboardService')) {
            self::$service = DashboardService::getInstance();
        }
        return self::$service;
    }

    /**
     * Render loading placeholder with modern spinner
     *
     * @param string $containerId
     * @param string $action
     */
    function renderPlaceholder($containerId, $action)
    {
        ?>
        <style>
            .wpdmpp-widget-loading {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 40px 20px;
                color: #64748b;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            }
            .wpdmpp-widget-loading-spinner {
                width: 32px;
                height: 32px;
                border: 3px solid #e2e8f0;
                border-top-color: #6366f1;
                border-radius: 50%;
                animation: wpdmpp-spin 0.8s linear infinite;
                margin-bottom: 12px;
            }
            .wpdmpp-widget-loading-text {
                font-size: 13px;
                color: #94a3b8;
            }
            @keyframes wpdmpp-spin {
                to { transform: rotate(360deg); }
            }
        </style>
        <div id="<?php echo esc_attr($containerId); ?>">
            <div class="wpdmpp-widget-loading">
                <div class="wpdmpp-widget-loading-spinner"></div>
                <div class="wpdmpp-widget-loading-text"><?php esc_html_e('Loading...', 'wpdm-premium-packages'); ?></div>
            </div>
        </div>
        <script>
            jQuery(function ($) {
                $('#<?php echo esc_js($containerId); ?>').load(ajaxurl, {action: '<?php echo esc_js($action); ?>'});
            });
        </script>
        <?php
    }

    /**
     * Sales Overview placeholder
     */
    function salesOverview()
    {
        $this->renderPlaceholder('wpdmpp-sales-overview', 'loadSalesOverview');
    }

    /**
     * Load Sales Overview content via AJAX
     */
    function loadSalesOverview()
    {
        if (!current_user_can(WPDM_ADMIN_CAP)) {
            wp_die(__('Permission denied', 'wpdm-premium-packages'));
        }

        $data = Session::get('sales_overview_html');
        if ($data) {
            echo $data;
            wp_die();
        }

        ob_start();
        include WPDMPP_TPL_DIR . 'dashboard-widgets/sales-overview.php';
        $data = ob_get_clean();
        Session::set('sales_overview_html', $data);
        echo $data;
        wp_die();
    }

    /**
     * Latest Orders placeholder
     */
    function latestOrders()
    {
        $this->renderPlaceholder('wpdmpp-latestOrders', 'loadLatestOrders');
    }

    /**
     * Load Latest Orders content via AJAX
     */
    function loadLatestOrders()
    {
        if (!current_user_can(WPDM_ADMIN_CAP)) {
            wp_die(__('Permission denied', 'wpdm-premium-packages'));
        }

        $data = Session::get('latest_orders_html');
        if ($data) {
            echo $data;
            wp_die();
        }

        ob_start();
        include WPDMPP_TPL_DIR . 'dashboard-widgets/latest-orders.php';
        $data = ob_get_clean();
        Session::set('latest_orders_html', $data);
        echo $data;
        wp_die();
    }

    /**
     * Recent Sales placeholder
     */
    function recentSales()
    {
        $this->renderPlaceholder('wpdmpp-recentSales', 'loadRecentSales');
    }

    /**
     * Load Recent Sales content via AJAX
     */
    function loadRecentSales()
    {
        if (!current_user_can(WPDM_ADMIN_CAP)) {
            wp_die(__('Permission denied', 'wpdm-premium-packages'));
        }

        $data = Session::get('recent_sales_html');
        if ($data) {
            echo $data;
            wp_die();
        }

        ob_start();
        include WPDMPP_TPL_DIR . 'dashboard-widgets/recent-sales.php';
        $data = ob_get_clean();
        Session::set('recent_sales_html', $data);
        echo $data;
        wp_die();
    }

    /**
     * Top Sales placeholder
     */
    function topSales()
    {
        $this->renderPlaceholder('wpdmpp-topSales', 'loadTopSales');
    }

    /**
     * Load Top Sales content via AJAX
     */
    function loadTopSales()
    {
        if (!current_user_can(WPDM_ADMIN_CAP)) {
            wp_die(__('Permission denied', 'wpdm-premium-packages'));
        }

        ob_start();
        include WPDMPP_TPL_DIR . 'dashboard-widgets/top-sales.php';
        $data = ob_get_clean();
        Session::set('top_sales_html', $data);
        echo $data;
        wp_die();
    }

    /**
     * Add dashboard widgets (legacy fallback)
     */
    function addDashboardWidget()
    {
        if (current_user_can(WPDM_ADMIN_CAP)) {
            wp_add_dashboard_widget('wpdmpp_sales_overview', __('Sales Overview', 'wpdm-premium-packages'), [$this, 'salesOverview']);
            wp_add_dashboard_widget('wpdmpp_lastest_orders', __('Latest Orders', 'wpdm-premium-packages'), [$this, 'latestOrders']);
            wp_add_dashboard_widget('wpdmpp_lastest_sales', __('Recently Sold Items', 'wpdm-premium-packages'), [$this, 'recentSales']);
            wp_add_dashboard_widget('wpdmpp_top_sales', __('Top Selling Items ( Last 90 Days )', 'wpdm-premium-packages'), [$this, 'topSales']);
        }
    }

    // =========================================================================
    // NEW SERVICE BRIDGE METHODS
    // =========================================================================

    /**
     * Get sales overview data via new service
     *
     * @return array
     */
    public static function getSalesOverviewData(): array
    {
        $service = self::service();
        return $service ? $service->getSalesOverview() : [];
    }

    /**
     * Get latest orders data via new service
     *
     * @return array
     */
    public static function getLatestOrdersData(): array
    {
        $service = self::service();
        return $service ? $service->getLatestOrders() : [];
    }

    /**
     * Get recent sales data via new service
     *
     * @return array
     */
    public static function getRecentSalesData(): array
    {
        $service = self::service();
        return $service ? $service->getRecentSales() : [];
    }

    /**
     * Get top sales data via new service
     *
     * @return array
     */
    public static function getTopSalesData(): array
    {
        $service = self::service();
        return $service ? $service->getTopSales() : [];
    }

    /**
     * Get dashboard summary via new service
     *
     * @return array
     */
    public static function getDashboardSummary(): array
    {
        $service = self::service();
        return $service ? $service->getDashboardSummary() : [];
    }

    /**
     * Clear all widget caches
     *
     * @return void
     */
    public static function clearAllCaches(): void
    {
        // Clear new service caches
        $service = self::service();
        if ($service) {
            $service->clearAllCaches();
        }

        // Also clear legacy session caches
        Session::clear('sales_overview_html');
        Session::clear('latest_orders_html');
        Session::clear('recent_sales_html');
        Session::clear('top_sales_html');
    }

    /**
     * Get all widgets data for API
     *
     * @return array
     */
    public static function getAllWidgetsData(): array
    {
        $service = self::service();
        return $service ? $service->getAllWidgetsData() : [];
    }
}

new DashboardWidgets();
