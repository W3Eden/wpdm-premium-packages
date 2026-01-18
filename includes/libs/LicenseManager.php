<?php
namespace WPDMPP\Libs;

use WPDMPP\License\LicenseService;
use WPDMPP\License\License;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

if( ! class_exists( 'LicenseManager' ) ):

    class LicenseManager{

        function __construct()
        {
            add_action( 'init', array( $this, 'getlicensekey' ) );
            add_action( 'init', array( $this, 'add_new_license' ) );
            add_action( 'init', array( $this, 'update_license' ) );
            add_action( 'init', array( $this, 'validate_license_key' ) );
            add_action( 'wp_ajax_wpdm_unlock_license', array( $this, 'unlock_license_key' ) );
            add_action( 'wp_ajax_wpdmpp_remove_domain', array( $this, 'remove_domain' ) );
        }

        // =========================================================================
        // BRIDGE TO NEW LICENSE SERVICE
        // =========================================================================

        /**
         * Get the new LicenseService instance
         *
         * @return LicenseService|null
         */
        public static function service(): ?LicenseService {
            if (class_exists('\WPDMPP\License\LicenseService')) {
                return LicenseService::getInstance();
            }
            return null;
        }

        /**
         * Find license by ID using new service
         *
         * @param int $id License ID
         * @return License|null
         */
        public static function findById(int $id): ?License {
            $service = self::service();
            if ($service) {
                return $service->findById($id);
            }
            return null;
        }

        /**
         * Find license by license key using new service
         *
         * @param string $licenseNo License key
         * @return License|null
         */
        public static function findByLicenseNo(string $licenseNo): ?License {
            $service = self::service();
            if ($service) {
                return $service->findByLicenseNo($licenseNo);
            }
            return null;
        }

        /**
         * Find license by order and product using new service
         *
         * @param string $orderId Order ID
         * @param int $productId Product ID
         * @return License|null
         */
        public static function findByOrderAndProduct(string $orderId, int $productId): ?License {
            $service = self::service();
            if ($service) {
                return $service->findByOrderAndProduct($orderId, $productId);
            }
            return null;
        }

        /**
         * Validate license using new service
         *
         * @param string $licenseKey License key
         * @param string $domain Domain to validate
         * @param bool $registerDomain Whether to register domain
         * @return array
         */
        public static function validateLicenseNew(string $licenseKey, string $domain, bool $registerDomain = true): array {
            $service = self::service();
            if ($service) {
                return $service->validateLicense($licenseKey, $domain, $registerDomain);
            }
            return ['status' => 'INVALID', 'error' => 'SERVICE_UNAVAILABLE'];
        }

        /**
         * Get or create license for order using new service
         *
         * @param string $orderId Order ID
         * @param int $productId Product ID
         * @param int $domainLimit Domain limit
         * @return array
         */
        public static function getOrCreateLicenseNew(string $orderId, int $productId, int $domainLimit = 1): array {
            $service = self::service();
            if ($service) {
                return $service->getOrCreateLicense($orderId, $productId, $domainLimit);
            }
            return ['success' => false, 'message' => 'Service unavailable'];
        }

        /**
         * Create a new license using new service
         *
         * @param array $data License data
         * @return array
         */
        public static function createLicenseNew(array $data): array {
            $service = self::service();
            if ($service) {
                return $service->createLicense($data);
            }
            return ['success' => false, 'errors' => ['general' => 'Service unavailable']];
        }

        /**
         * Update a license using new service
         *
         * @param int $id License ID
         * @param array $data License data
         * @return array
         */
        public static function updateLicenseNew(int $id, array $data): array {
            $service = self::service();
            if ($service) {
                return $service->updateLicense($id, $data);
            }
            return ['success' => false, 'errors' => ['general' => 'Service unavailable']];
        }

        /**
         * Delete a license using new service
         *
         * @param int $id License ID
         * @return array
         */
        public static function deleteLicenseNew(int $id): array {
            $service = self::service();
            if ($service) {
                return $service->deleteLicense($id);
            }
            return ['success' => false, 'message' => 'Service unavailable'];
        }

        /**
         * Clear domains for a license using new service
         *
         * @param int $id License ID
         * @return array
         */
        public static function clearDomainsNew(int $id): array {
            $service = self::service();
            if ($service) {
                return $service->clearDomains($id);
            }
            return ['success' => false, 'message' => 'Service unavailable'];
        }

        /**
         * Remove a domain from license using new service
         *
         * @param int $id License ID
         * @param string $domain Domain to remove
         * @return array
         */
        public static function removeDomainNew(int $id, string $domain): array {
            $service = self::service();
            if ($service) {
                return $service->removeDomain($id, $domain);
            }
            return ['success' => false, 'message' => 'Service unavailable'];
        }

        /**
         * Get licenses for order using new service
         *
         * @param string $orderId Order ID
         * @return array
         */
        public static function getLicensesForOrderNew(string $orderId): array {
            $service = self::service();
            if ($service) {
                return $service->getLicensesForOrder($orderId);
            }
            return [];
        }

        /**
         * Get licenses for user using new service
         *
         * @param int $userId User ID
         * @return array
         */
        public static function getLicensesForUserNew(int $userId): array {
            $service = self::service();
            if ($service) {
                return $service->getLicensesForUser($userId);
            }
            return [];
        }

        /**
         * Get license statistics using new service
         *
         * @return array
         */
        public static function getStatisticsNew(): array {
            $service = self::service();
            if ($service) {
                return $service->getStatistics();
            }
            return [];
        }

        // =========================================================================
        // LEGACY METHODS
        // =========================================================================

        public static function generate_licensekey(){
            $licenseno = strtoupper(substr(uniqid(rand()), 3, 5) . '-' . substr(uniqid(rand()), 3, 5) . '-' . substr(uniqid(rand()), 3, 5) . '-' . substr(uniqid(rand()), 3, 5));
            return $licenseno;
        }

        function unlock_license_key(){
            if(current_user_can(WPDMPP_ADMIN_CAP) && isset($_REQUEST['unlock_license']) && isset( $_POST['__suc'] ) && wp_verify_nonce( $_POST['__suc'], NONCE_KEY ) ){
                global $wpdb;
                $wpdb->update("{$wpdb->prefix}ahm_licenses", array('domain' => ''), array('id' => (int)$_REQUEST['unlock_license']));
                ob_clean();
                wp_die('ok');
            }
            wp_send_json_error( array( 'message' => __( 'Unauthorized access or invalid request.', 'wpdm-premium-packages' ) ) );
        }

        function remove_domain(){
            // Verify nonce for CSRF protection
            if ( ! wp_verify_nonce( wpdm_query_var( '__rdnonce', 'txt' ), 'wpdmpp_remove_domain' ) ) {
                wp_send_json( array( 'success' => false, 'message' => __( "Security check failed", "wpdm-premium-packages" ) ) );
            }

            if(is_user_logged_in()){
                global $wpdb;
                $licno = wpdm_query_var('license', 'txt');
                $lic = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_licenses WHERE licenseno = %s", $licno ) );

                if ( ! $lic ) {
                    wp_send_json( array( 'success' => false, 'message' => __( "License not found", "wpdm-premium-packages" ) ) );
                }

                $order = new Order($lic->oid);

                //Neither a customer not an admin
                if((int)$order->uid !== (int)get_current_user_id() && !current_user_can(WPDM_ADMIN_CAP)) wp_send_json(array('success' => false, 'message' => __( "Unauthorized access", "wpdm-premium-packages" )));

                $domains = maybe_unserialize($lic->domain);
                if ( ! is_array( $domains ) ) {
                    $domains = array();
                }
                $domain = wpdm_query_var('domain', 'txt');
                $index = array_search($domain, $domains);
                if($index !== false) {
	                $_domains = [];
                    unset($domains[$index]);
                    foreach ($domains as $domain){
                        $_domains[] = $domain;
                    }
                    $domains = count($_domains) > 0 ? serialize($_domains) : '';
                    $wpdb->update("{$wpdb->prefix}ahm_licenses", array('domain' => $domains), array('id' => $lic->id));
                }
                ob_clean();
                wp_send_json(array('success' => true, 'message' => __( "Domain is removed", "wpdm-premium-packages" )));
            } else
                wp_send_json(array('success' => false, 'message' => __( "Unauthorized access", "wpdm-premium-packages" )));
        }


        function validate_license_key(){
            global $wpdb;
            //print_r($_REQUEST);die('ok');
            if(wpdm_query_var('wpdmLicense') === 'validate') {

                $licenseKey = wpdm_query_var('licenseKey');
                $domain = wpdm_query_var('domain');

                if(!$licenseKey || !$domain) wp_send_json(array('status' => 'INVALID', 'error' => 'REQUEST_INVALID', 'download_url' => '', 'request' => $_REQUEST));

                // Rate limiting: 30 attempts per minute per IP + license key combination
                // This allows legitimate software to check frequently while preventing brute-force attacks
                $rate_key = 'license_validate_' . md5( $licenseKey );
                $rate_limit = RateLimiter::check( $rate_key, 30, 60 );

                if ( $rate_limit['limited'] ) {
                    // Send rate limit headers for API clients
                    RateLimiter::sendHeaders( 30, $rate_limit['remaining'], time() + $rate_limit['retry_after'] );
                    wp_send_json( array(
                        'status'      => 'ERROR',
                        'error'       => 'RATE_LIMITED',
                        'message'     => __( 'Too many validation requests. Please try again later.', 'wpdm-premium-packages' ),
                        'retry_after' => $rate_limit['retry_after'],
                    ) );
                }

                // Also add IP-based rate limiting to prevent scanning for valid license keys
                $ip_rate_limit = RateLimiter::check( 'license_validate_ip', 100, 60 );
                if ( $ip_rate_limit['limited'] ) {
                    RateLimiter::sendHeaders( 100, $ip_rate_limit['remaining'], time() + $ip_rate_limit['retry_after'] );
                    wp_send_json( array(
                        'status'      => 'ERROR',
                        'error'       => 'RATE_LIMITED',
                        'message'     => __( 'Too many requests from this IP. Please try again later.', 'wpdm-premium-packages' ),
                        'retry_after' => $ip_rate_limit['retry_after'],
                    ) );
                }

                $productId = wpdm_query_var('productId');
                $license = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_licenses WHERE licenseno = %s", $licenseKey ) );
				//wp_send_json($license);
                if ($license) {
	                $activation_date = $license->activation_date;
	                $activation_date = (int)$activation_date > 0 ? $activation_date : time();
                    $domains = maybe_unserialize($license->domain);
                    if (!is_array($domains)) $domains = array();

					if(!$license->oid)  wp_send_json(array('status' => 'INVALID', 'error' => 'ORDER_ISSUE', 'expire' => '', 'expire_date' => '', 'download_url' => ''));

	                $order = (new Order())->getOrder($license->oid);

	                if (!$order || ($order->order_id != '' && !in_array($order->order_status, array('Completed', 'Expired', 'Gifted')))) {

		                wp_send_json(array('status' => 'INVALID', 'error' => 'ORDER_ISSUE', 'expire' => $order->expire_date, 'expire_date' => $order->expire_date, 'download_url' => ''));

	                }

	                if($order->order_status === 'Expired' && !get_wpdmpp_option('license_key_validity', 0, 'int')) {
		                wp_send_json(array('status' => 'INVALID', 'error' => 'ORDER_EXPIRED', 'download_url' => ''));
	                }

                    //if($license->status == 0) $validity = array('status' => 'INACTIVE', 'error' => 'NOT_ACTIVE');

                    //$productCode = esc_attr(get_post_meta($license->pid, '__wpdm_product_code', true));

                    //if ($productCode !== '' && $productId !== $productCode) wp_send_json(array('status' => 'INVALID', 'error' => 'INVALID_PRODUCT'));

                    if (count($domains) >= $license->domain_limit && $license->domain_limit > 0 && !in_array($domain, $domains)) $validity = array('status' => 'INVALID', 'error' => 'USAGE_LIMIT_REACHED');
                    else if ((count($domains) < $license->domain_limit || $license->domain_limit == 0) && !in_array($domain, $domains)) {
                        $domains[] = $domain;
                        $wpdb->update("{$wpdb->prefix}ahm_licenses", array('domain' => serialize($domains), 'activation_date' => $activation_date), array('id' => $license->id));

	                        $validity = array('status' => 'VALID', 'expire_date' => $license->expire_date, 'activation_date' => $license->activation_date, 'order_status' => $order->order_status, 'order_id' => $order->order_id, 'auto_renew' => (int)$order->auto_renew);
                    } else if (in_array($domain, $domains)) {
                        $status = ($license->expire_date > time() || $license->expire_date == 0) ? 'VALID' : 'EXPIRED';
                        $validity = array('status' => $status, 'expire' => $license->expire_date, 'expire_date' => $license->expire_date, 'activation_date' => $license->activation_date, 'order_status' => $order->order_status, 'order_id' => $order->order_id, 'auto_renew' => (int)$order->auto_renew);
                    } else {
                        $validity = array('status' => 'INVALID', 'error' => 'USAGE_LIMIT_REACHED');
                    }
                } else {
                    $validity = array('status' => 'INVALID', 'error' => 'LICENSE_KEY_NOT_FOUND');
                }
                if ($validity['status'] === 'VALID') {
                    $download_url = '';
                    if (is_object($order)) {
                        if ($order->order_status === 'Completed') {
                            $files = get_post_meta($license->pid, '__wpdm_files', true);
                            if(is_array($files)) {
                                foreach ($files as $index => $file) {
                                    $download_url = \WPDMPP\WPDMPremiumPackage::customerDownloadURL($license->pid, $license->oid, array('domain' => $domain)) . "&ind={$index}";  //home_url("/?wpdmdl={$license->pid}&oid={$license->oid}&ind=" . $index);
                                    break;
                                }
                            }
                        }
                        $validity['download_url'] = $download_url;
                        $validity['expire'] = $order->expire_date;
                    }
                }
                wp_send_json($validity);
            }
        }

        function add_new_license(){
            if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'addlicense' && current_user_can(WPDMPP_ADMIN_CAP) && isset( $_POST['__suc'] ) && wp_verify_nonce( $_POST['__suc'], NONCE_KEY ) ){
                global $wpdb;
                $license = $_REQUEST['license'];
                if(trim($license['domain']) != '') {
                    $license['domain'] = str_replace("\r", "", esc_attr($license['domain']));
                    $license['domain'] = explode("\n", $license['domain']);
                    $license['domain'] = array_unique($license['domain']);
                    $license['domain'] = serialize($license['domain']);
                }
                $license['activation_date'] = strtotime($license['activation_date']);
                if($license['expire_date'] != '')
                    $license['expire_date'] = strtotime($license['expire_date']);
                else
                    $license['expire_date'] = 0;
                $wpdb->insert("{$wpdb->prefix}ahm_licenses", $license);
                wp_safe_redirect( admin_url( 'edit.php?post_type=wpdmpro&page=pp-license' ) );
                exit;
            }
        }

        function update_license(){
            if(isset($_REQUEST['do']) && $_REQUEST['do'] == 'updatelicense' && current_user_can(WPDMPP_ADMIN_CAP) && isset( $_POST['__suc'] ) && wp_verify_nonce( $_POST['__suc'], NONCE_KEY ) ){
                global $wpdb;
                $license = $_REQUEST['license'];
                if(trim($license['domain']) != '') {
                    $license['domain'] = str_replace("\r", "", sanitize_textarea_field($license['domain']));
                    $license['domain'] = explode("\n", $license['domain']);
                    $license['domain'] = array_unique($license['domain']);
                    $license['domain'] = serialize($license['domain']);
                }
                $license['activation_date'] = strtotime($license['activation_date']);
                if($license['expire_date'] != '')
                    $license['expire_date'] = strtotime($license['expire_date']);
                else
                    $license['expire_date'] = 0;
                $wpdb->update("{$wpdb->prefix}ahm_licenses", $license, array('id' => (int)$_REQUEST['id']));
                wp_safe_redirect( admin_url( 'edit.php?post_type=wpdmpro&page=pp-license' ) );
                exit;
            }
        }

        function getlicensekey()
        {
            if (!isset($_REQUEST['execute']) || $_REQUEST['execute'] != 'getlicensekey' || !is_user_logged_in()) return;
            global $wpdb, $current_user;
            $current_user = wp_get_current_user();
            $oid = sanitize_text_field($_REQUEST['orderid']);
            $pid = intval($_REQUEST['fileid']);
            $order = new \WPDMPP\Libs\Order();
            $odata = $order->GetOrder($oid);
            $items = unserialize($odata->items);

            if (in_array($pid, $items) && $odata->order_status == 'Completed' &&  ( $current_user->ID == $odata->uid || current_user_can(WPDM_ADMIN_CAP) )) {
                $licenseinfo = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_licenses WHERE oid = %s AND pid = %d", $oid, $pid ) );
                if (!$licenseinfo) {
                    $_license = $wpdb->get_var( $wpdb->prepare( "SELECT license FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s AND pid = %d", $oid, $pid ) );
                    $_license = maybe_unserialize($_license);
                    $limit = 1;
                    if(isset($_license, $_license['info'], $_license['info']['use']))
                        $limit = $_license['info']['use'];

                    $licenseno = self::generate_licensekey();

					$licenseno = apply_filters("wpdmpp_generate_license_key", $licenseno, $oid, $pid, $limit);

                    $wpdb->insert("{$wpdb->prefix}ahm_licenses", array('licenseno' => $licenseno, 'domain_limit' => $limit, 'status' => 1, 'oid' => $oid, 'pid' => $pid));

                    wp_send_json(array('key' => $licenseno, 'domains' => array()));
                    //die($licenseno);
                } else {
                    $domains = maybe_unserialize($licenseinfo->domain);
                    $domains = is_array($domains)?$domains:array();
                    wp_send_json(array('key' => $licenseinfo->licenseno, 'domains' => $domains));
                    //die($licenseno);
                }

            } else {
                wp_send_json_error( array( 'message' => __( 'Access denied or invalid order.', 'wpdm-premium-packages' ) ) );
            }
        }

        function wpdm_pp_add_domain()
        {
            if (!$_POST || !$_GET['id']) return;
            global $current_user, $wpdb;
            $current_user = wp_get_current_user();
            $order = new \WPDMPP\Libs\Order();
            $item = (int)$_GET['item'];
            $oid = sanitize_text_field($_GET['id']);
            $ord = $order->GetOrder($oid);
            $cart_data = unserialize($ord->cart_data);
            $mxd = $cart_data[$item] ? $cart_data[$item] : 1;
            if ($ord->uid != $current_user->ID || $_POST['domain'] == '' || !$current_user->ID || $ord->uid == '') return false;

            $lic = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_licenses WHERE oid = %s AND pid = %d", $oid, $item ) );

            $domain = is_array(unserialize($lic->domain)) ? unserialize($lic->domain) : array($lic->domain);
            $licenseno = self::generate_licensekey();
            if (count($domain) == 1 && $domain[0] == '') $domain = array();

            if (count($domain) < $mxd) {
                $domain[] = str_replace(array("http://", "https://", "www."), "", strtolower(sanitize_text_field($_POST['domain'])));
                $domain = array_unique($domain);

                if ($lic->id > 0)
                    $wpdb->update("{$wpdb->prefix}ahm_licenses", array('domain' => serialize($domain)), array('oid' => $oid, 'pid' => $item));
                else
                    $wpdb->insert("{$wpdb->prefix}ahm_licenses", array('domain' => serialize($domain), 'licenseno' => $licenseno, 'oid' => $oid, 'pid' => $item));
            }
	        $return = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw($_SERVER['HTTP_REFERER']) : home_url('/');
            wp_safe_redirect( $return );
            exit;
        }



    }

endif;

new LicenseManager();
