<?php
/**
 * License Admin Service
 *
 * Handles the License Manager admin page functionality.
 *
 * @package WPDMPP\Admin\License
 * @since 7.0.0
 */

namespace WPDMPP\Admin\License;

use WPDMPP\Admin\HasViews;

defined('ABSPATH') || exit;

class LicenseAdminService
{
    use HasViews;

    /**
     * Singleton instance
     *
     * @var LicenseAdminService|null
     */
    private static ?LicenseAdminService $instance = null;

    /**
     * Get singleton instance
     *
     * @return LicenseAdminService
     */
    public static function getInstance(): LicenseAdminService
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
     * Render the license manager page
     *
     * @return void
     */
    public function render(): void
    {
        global $wpdb;

        $l = 30;
        $p = wpdm_query_var('paged', 'int');
        $p = $p > 0 ? $p : 1;
        $s = ($p - 1) * $l;

        $task = wpdm_query_var('task', 'txt');

        switch ($task) {
            case 'NewLicense':
                $this->includeView('new-license');
                break;

            case 'editlicense':
                $this->renderEditLicense($wpdb);
                break;

            default:
                $this->renderLicenseList($wpdb, $s, $l, $p);
                break;
        }
    }

    /**
     * Render edit license form
     *
     * @param \wpdb $wpdb
     * @return void
     */
    private function renderEditLicense(\wpdb $wpdb): void
    {
        $lid = wpdm_query_var('id', 'int');

        // Handle license update
        if (isset($_POST['do']) && $_POST['do'] == 'updatelicense' && current_user_can('manage_options')) {
            \WPDM\__\__::isAuthentic('__suc', NONCE_KEY, 'manage_options', false);
            $license = wpdm_sanitize_array($_POST['license']);

            if (isset($license['domain']) && trim($license['domain']) != '') {
                $license['domain'] = explode("\n", $license['domain']);
                $license['domain'] = array_map('sanitize_text_field', $license['domain']);
                $license['domain'] = maybe_serialize($license['domain']);
            }

            if (isset($license['activation_date'])) {
                $license['activation_date'] = strtotime(sanitize_text_field($license['activation_date']));
            }

            $wpdb->update("{$wpdb->prefix}ahm_licenses", $license, array('id' => wpdm_query_var('lid', 'int')));
        }

        $license = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ahm_licenses WHERE id = %d", $lid));
        $this->includeView('edit-license', compact('license', 'lid'));
    }

    /**
     * Render license list
     *
     * @param \wpdb $wpdb
     * @param int $s Start offset
     * @param int $l Limit
     * @param int $p Current page
     * @return void
     */
    private function renderLicenseList(\wpdb $wpdb, int $s, int $l, int $p): void
    {
        // Handle bulk delete
        if (isset($_GET['task']) && $_GET['task'] == 'delete_selected' && wp_verify_nonce(wpdm_query_var('_wpnonce'), 'wpdmpp_delete_licenses')) {
            if (current_user_can('manage_options') && wpdm_query_var('id')) {
                $ids = wpdm_query_var('id');
                if (is_array($ids)) {
                    $ids = array_map('absint', $ids);
                    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
                    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ahm_licenses WHERE id IN ($placeholders)", $ids));
                }
            }
        }

        // Build WHERE clauses with prepared statements
        $where_clauses = array('1=1');
        $where_values = array();

        if (wpdm_query_var('licenseno', 'txt') != '') {
            $where_clauses[] = "licenseno = %s";
            $where_values[] = wpdm_query_var('licenseno', 'txt');
        }
        if (wpdm_query_var('oid', 'txt') != '') {
            $where_clauses[] = "oid = %s";
            $where_values[] = wpdm_query_var('oid', 'txt');
        }
        if (wpdm_query_var('link', 'txt') != '') {
            $where_clauses[] = "domain LIKE %s";
            $where_values[] = '%' . $wpdb->esc_like(wpdm_query_var('link', 'txt')) . '%';
        }

        $where_sql = implode(' AND ', $where_clauses);

        if (!empty($where_values)) {
            $t = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ahm_licenses WHERE {$where_sql}", $where_values));
            $where_values[] = $s;
            $where_values[] = $l;
            $licenses = $wpdb->get_results($wpdb->prepare(
                "SELECT l.*, f.post_title AS productname FROM {$wpdb->prefix}ahm_licenses l, {$wpdb->prefix}posts f WHERE l.pid = f.ID AND {$where_sql} ORDER BY id DESC LIMIT %d, %d",
                $where_values
            ));
        } else {
            $t = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ahm_licenses");
            $licenses = $wpdb->get_results($wpdb->prepare(
                "SELECT l.*, f.post_title AS productname FROM {$wpdb->prefix}ahm_licenses l, {$wpdb->prefix}posts f WHERE l.pid = f.ID ORDER BY id DESC LIMIT %d, %d",
                $s,
                $l
            ));
        }

        $this->includeView('manage-license', compact('licenses', 't', 'l', 's', 'p'));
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
