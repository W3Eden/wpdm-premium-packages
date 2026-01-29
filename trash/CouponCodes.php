<?php

namespace WPDMPP\Libs;

// Exit if accessed directly
use WPDM\__\__;
use WPDM\__\TempStorage;
use WPDMPP\Coupon\CouponService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CouponCodes' ) ):

	class CouponCodes {

		function __construct() {
			add_action( 'init', array( $this, 'add_coupon' ) );
			add_action( 'init', array( $this, 'update_coupon' ) );
			add_action( 'wp_ajax_wpdmpp_delete_coupon', array( $this, 'delete_coupon' ) );
			add_action( 'wp_ajax_wpdmpp_get_couponed_orders', array( $this, 'view_orders' ) );
		}

		// =====================================================================
		// BRIDGE TO NEW COUPON SERVICE
		// =====================================================================

		/**
		 * Get the new CouponService instance
		 *
		 * @return CouponService|null
		 */
		private static function getService(): ?CouponService {
			if (class_exists('\WPDMPP\Coupon\CouponService')) {
				return CouponService::getInstance();
			}
			return null;
		}

		/**
		 * Get CouponService for external access
		 *
		 * @return CouponService|null
		 */
		public function service(): ?CouponService {
			return self::getService();
		}

		/**
		 * Validate coupon using new service (with fallback to legacy)
		 *
		 * @param string $code      Coupon code
		 * @param float  $cartTotal Cart total
		 * @param array  $cartItems Cart items
		 * @param string $email     Customer email
		 * @return array
		 */
		public static function validateCouponNew(string $code, float $cartTotal, array $cartItems = [], string $email = ''): array {
			$service = self::getService();
			if ($service) {
				return $service->validateCoupon($code, $cartTotal, $cartItems, $email ?: null);
			}
			// Fallback to legacy validation
			$discount = self::validate_coupon($code, 0, $cartItems);
			return [
				'valid' => $discount !== false,
				'coupon' => $discount !== false ? self::find($code) : null,
				'error' => $discount === false ? 'invalid' : null,
				'message' => $discount === false ? __('Invalid coupon', 'wpdm-premium-packages') : null,
				'discount' => $discount ?: 0,
			];
		}

		/**
		 * Apply coupon using new service
		 *
		 * @param string $code Coupon code
		 * @return array
		 */
		public static function applyCouponNew(string $code): array {
			$service = self::getService();
			if ($service) {
				$cartTotal = wpdmpp_get_cart_subtotal();
				$cartItems = WPDMPP()->cart->getItems();
				$email = is_user_logged_in() ? wp_get_current_user()->user_email : null;
				return $service->applyCoupon($code, $cartTotal, $cartItems, $email);
			}
			// Fallback to legacy
			$discount = self::validate_coupon($code);
			if ($discount !== false) {
				$_SESSION['wpdmpp_coupon_code'] = strtoupper($code);
				return ['success' => true, 'discount' => $discount, 'message' => __('Coupon applied', 'wpdm-premium-packages')];
			}
			return ['success' => false, 'discount' => 0, 'message' => __('Invalid coupon', 'wpdm-premium-packages')];
		}

		/**
		 * Remove applied coupon using new service
		 *
		 * @return array
		 */
		public static function removeCouponNew(): array {
			$service = self::getService();
			if ($service) {
				return $service->removeCoupon();
			}
			// Fallback to legacy
			unset($_SESSION['wpdmpp_coupon_code']);
			return ['success' => true, 'message' => __('Coupon removed', 'wpdm-premium-packages')];
		}

		/**
		 * Get applied coupon using new service
		 *
		 * @return \WPDMPP\Coupon\Coupon|object|null
		 */
		public static function getAppliedCouponNew() {
			$service = self::getService();
			if ($service) {
				return $service->getAppliedCoupon();
			}
			// Fallback to legacy
			if (isset($_SESSION['wpdmpp_coupon_code'])) {
				return self::find($_SESSION['wpdmpp_coupon_code']);
			}
			return null;
		}

		/**
		 * Find best auto-apply coupon using new service
		 *
		 * @param float $cartTotal Cart total
		 * @return \WPDMPP\Coupon\Coupon|null
		 */
		public static function findBestAutoApplyCouponNew(float $cartTotal) {
			$service = self::getService();
			if ($service) {
				return $service->findBestAutoApplyCoupon($cartTotal);
			}
			return null;
		}

		/**
		 * Create coupon using new service (admin)
		 *
		 * @param array $data Coupon data
		 * @return array
		 */
		public static function createCouponNew(array $data): array {
			$service = self::getService();
			if ($service) {
				return $service->createCoupon($data);
			}
			return ['success' => false, 'errors' => ['general' => __('Coupon service not available', 'wpdm-premium-packages')]];
		}

		/**
		 * Update coupon using new service (admin)
		 *
		 * @param int   $id   Coupon ID
		 * @param array $data Coupon data
		 * @return array
		 */
		public static function updateCouponNew(int $id, array $data): array {
			$service = self::getService();
			if ($service) {
				return $service->updateCoupon($id, $data);
			}
			return ['success' => false, 'errors' => ['general' => __('Coupon service not available', 'wpdm-premium-packages')]];
		}

		/**
		 * Delete coupon using new service (admin)
		 *
		 * @param int $id Coupon ID
		 * @return array
		 */
		public static function deleteCouponNew(int $id): array {
			$service = self::getService();
			if ($service) {
				return $service->deleteCoupon($id);
			}
			return ['success' => false, 'message' => __('Coupon service not available', 'wpdm-premium-packages')];
		}

		/**
		 * Get coupon statistics using new service
		 *
		 * @param string $code Coupon code
		 * @return array
		 */
		public static function getCouponStatsNew(string $code): array {
			$service = self::getService();
			if ($service) {
				return $service->getCouponStats($code);
			}
			return [];
		}

		/**
		 * Generate unique code using new service
		 *
		 * @param int    $length Code length
		 * @param string $prefix Code prefix
		 * @return string
		 */
		public static function generateCodeNew(int $length = 8, string $prefix = ''): string {
			$service = self::getService();
			if ($service) {
				return $service->generateCode($length, $prefix);
			}
			// Fallback to simple generation
			$characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
			$code = $prefix;
			for ($i = 0; $i < $length; $i++) {
				$code .= $characters[random_int(0, strlen($characters) - 1)];
			}
			return $code;
		}

		// =====================================================================
		// LEGACY METHODS (maintained for backward compatibility)
		// =====================================================================

		static function find( $coupon_code ) {
			global $wpdb;
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_coupons WHERE code = %s", $coupon_code ) );

			return $row;
		}

		static function get( $ID ) {
			global $wpdb;
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_coupons WHERE ID = %d", absint( $ID ) ) );

			return $row;
		}

		function add_coupon() {
			if ( isset( $_REQUEST['do'] ) && $_REQUEST['do'] == 'addcoupon' && current_user_can( WPDMPP_ADMIN_CAP ) && isset( $_POST['__anc'] ) && wp_verify_nonce( $_POST['__anc'], NONCE_KEY ) ) {
				global $wpdb;
				$coupon = wpdm_sanitize_array( $_REQUEST['coupon'] );

				if ( $coupon['expire_date'] != '' ) {
					$coupon['expire_date'] = strtotime( $coupon['expire_date'] );
				} else {
					$coupon['expire_date'] = 0;
				}

				$wpdb->insert( "{$wpdb->prefix}ahm_coupons", $coupon );
				//$wpdb->show_errors();
				//$wpdb->print_error();
				wp_safe_redirect( admin_url( 'edit.php?post_type=wpdmpro&page=pp-coupon-codes' ) );
				exit;
			}
		}

		function update_coupon() {
			if ( isset( $_REQUEST['do'] ) && $_REQUEST['do'] == 'updatecoupon' && current_user_can( WPDMPP_ADMIN_CAP ) && isset( $_POST['__ucc'] ) && wp_verify_nonce( $_POST['__ucc'], NONCE_KEY ) ) {
				global $wpdb;
				$coupon = wpdm_sanitize_array( $_REQUEST['coupon'] );

				if ( $coupon['expire_date'] != '' ) {
					$coupon['expire_date'] = strtotime( $coupon['expire_date'] );
				} else {
					$coupon['expire_date'] = 0;
				}
				$coupon = __::sanitize_array( $coupon, 'kses' );
				$wpdb->update( "{$wpdb->prefix}ahm_coupons", $coupon, array( 'ID' => absint( $_REQUEST['ID'] ) ) );
				wp_safe_redirect( admin_url( 'edit.php?post_type=wpdmpro&page=pp-coupon-codes' ) );
				exit;
			}
		}

		static function increase_coupon_usage_count( $coupon ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}ahm_coupons SET used = used + 1 WHERE code = %s", $coupon['coupon_code'] ) );
		}

		static function validate_coupon( $code, $product = 0, $items = null ) {

			$coupon   = self::find( $code );
			$car_data = $items ?: WPDMPP()->cart->getItems();

			if ( ! $coupon || ! $car_data ) {
				return false;
			}

			$amount = wpdmpp_get_cart_subtotal();
			if ( $coupon->expire_date > 0 && $coupon->expire_date < time() ) {
				return false;
			}

			if ( $coupon->usage_limit > 0 && $coupon->usage_limit <= $coupon->used ) {
				return false;
			}
			if ( $coupon->min_order_amount > 0 && $coupon->min_order_amount > $amount ) {
				return false;
			}
			if ( $coupon->max_order_amount > 0 && $coupon->max_order_amount < $amount ) {
				return false;
			}

			if ( $product === 0 && wpdm_valueof( $car_data, "{$coupon->product}/coupon" ) === $coupon ) {
				return false;
			}

			if ( $coupon->product && ! in_array( $coupon->product, array_keys( $car_data ) ) ) {
				return false;
			}

			$product = $coupon->product;

			$total_amount = $product == 0 ? $amount : $car_data[ $product ]['price'] * $car_data[ $product ]['quantity'];

			$discount = 0;
			if ( $product == 0 && $coupon->type == 'fixed' ) {
				$discount = $coupon->discount;
			} else if ( $product > 0 && $coupon->type == 'fixed' ) {
				$discount = $coupon->discount * $car_data[ $product ]['quantity'];
			} else {
				$discount = number_format( $total_amount * $coupon->discount / 100, 2, ".", "" );
				if ( $discount > $total_amount ) {
					$discount = $total_amount;
				}
			}

			return floatval( $discount );
		}

		function delete_coupon() {
			__::isAuthentic( 'dcpnonce', WPDM_PRI_NONCE, WPDMPP_ADMIN_CAP );
			if ( current_user_can( WPDMPP_ADMIN_CAP ) ) {
				global $wpdb;
				$wpdb->delete( "{$wpdb->prefix}ahm_coupons", array( 'ID' => absint( $_REQUEST['ID'] ) ) );
				wp_die( 'OK' );
			}
			wp_die( 'ERROR' );
		}

		function auto_coupon( $total = 0 ) {
			global $wpdb;
			$total           = (double) $total;
			$discount_amount = 0;
			$code            = '';
			$now             = time();

			$coupons = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_coupons WHERE auto_apply = 1 AND min_order_amount <= %f AND (expire_date = 0 OR expire_date > %d)", $total, $now ) );

			foreach ( $coupons as $_coupon ) {
				$_discount_amount = self::validate_coupon( $_coupon->code );
				if ( $_discount_amount > $discount_amount ) {
					$discount_amount = $_discount_amount;
					$code            = $_coupon->code;
				}
			}
			if ( $code && $discount_amount > 0 ) {
				$coupon_info = WPDMPP()->cart->applyCoupon( $code );

				return $coupon_info;
			}

			return false;
		}

		function get_orders( $coupon_code ) {
			global $wpdb;
			$orders = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE coupon_code = %s", $coupon_code ) );

			return $orders;
		}

		function view_orders() {
			__::isAuthentic( 'cononce', WPDM_PRI_NONCE, WPDMPP_ADMIN_CAP );
			$code = wpdm_query_var( 'coupon_code', 'txt' );
			if ( ! $code ) {
				wp_die( esc_html__( 'Coupon code missing!', 'wpdm-premium-packages' ) );
			}
			$orders = $this->get_orders( $code );
			foreach ( $orders as $order ) {
				?>
				<div
					onclick="window.open('<?php echo esc_url( admin_url( 'edit.php?post_type=wpdmpro&page=orders&task=vieworder&id=' . urlencode($order->order_id) ) ); ?>')"
					class="panel panel-default c-pointer">
					<div class="panel-body">
						<div class="media">
							<div class="pull-right">
								<h3 class="text-success"><?php echo esc_html( wpdmpp_price_format( $order->total ) ); ?></h3>
							</div>
							<div class="media-body">
								<strong><?php echo esc_html( $order->order_id ); ?></strong><br/>
								<small><?php echo esc_html( wp_date( get_option( 'date_format' ), $order->date ) ); ?></small>
							</div>
						</div>
					</div>
				</div>
				<?php
			}
			wp_die();
		}


	}


endif;
