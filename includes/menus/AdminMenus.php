<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPDMPPAdminMenus' ) ):

	class WPDMPPAdminMenus {

		function __construct() {
			if ( is_admin() ) {
				add_action( 'admin_menu', array( $this, 'wpdmpp_menu' ) );
			}

		}

		/**
		 * Menu for the Premium Package
		 */
		function wpdmpp_menu() {
			/*add_submenu_page( 'edit.php?post_type=wpdmpro', __( 'Sales Overview', "wpdm-premium-packages" ), __( 'Sales Overview', "wpdm-premium-packages" ), WPDM_MENU_ACCESS_CAP, 'sales', array(
				$this,
				'wpdmpp_sales'
			) );*/
			add_submenu_page( 'edit.php?post_type=wpdmpro', __( 'Orders', "wpdm-premium-packages" ), __( 'Orders', "wpdm-premium-packages" ), WPDM_MENU_ACCESS_CAP, 'orders', array(
				$this,
				'wpdmpp_orders'
			) );
			add_submenu_page( 'edit.php?post_type=wpdmpro', __( 'License Manager', "wpdm-premium-packages" ), __( 'License Manager', "wpdm-premium-packages" ), WPDM_MENU_ACCESS_CAP, 'pp-license', array(
				$this,
				'wpdmpp_license'
			) );
			add_submenu_page( 'edit.php?post_type=wpdmpro', __( 'Coupon Codes', "wpdm-premium-packages" ), __( 'Coupon Codes', "wpdm-premium-packages" ), WPDM_MENU_ACCESS_CAP, 'pp-coupon-codes', array(
				$this,
				'wpdmpp_all_coupons'
			) );
			add_submenu_page( 'edit.php?post_type=wpdmpro', __( 'Customers', "wpdm-premium-packages" ), __( 'Customers', "wpdm-premium-packages" ), WPDM_MENU_ACCESS_CAP, 'customers', array(
				$this,
				'wpdmpp_customers'
			) );
			add_submenu_page( 'edit.php?post_type=wpdmpro', __( 'Payouts', "wpdm-premium-packages" ), __( 'Payouts', "wpdm-premium-packages" ), WPDM_MENU_ACCESS_CAP, 'payouts', array(
				$this,
				'wpdmpp_all_payouts'
			) );
		}

		function wpdmpp_sales() {
			include( 'templates/orders/sales-overview.php' );
		}

		/**
		 * All Orders list
		 */
		function wpdmpp_orders() {
			if ( ! current_user_can( WPDM_MENU_ACCESS_CAP ) ) {
				return;
			}

			$orderObj = new \WPDMPP\Libs\Order();
			global $wpdb;
			$l             = 15;
			$currency_sign = wpdmpp_currency_sign();
			$p             = wpdm_query_var( 'paged', 'int' );
			$p             = $p > 0 ? $p : 1;
			$s             = ( $p - 1 ) * $l;
			$order_id      = isset( $_GET['id'] ) && is_array( $_GET['id'] ) ? wpdm_sanitize_array( $_GET['id'] ) : wpdm_query_var( 'id', 'txt' );

			if ( isset( $_GET['task'] ) && $_GET['task'] == 'delete_order' && wp_verify_nonce( wpdm_query_var( '_wpnonce' ), 'wpdmpp_delete_order' ) ) {
				$order_id = wpdm_query_var( 'id', 'txt' );
				$ret      = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s", $order_id ) );

				if ( $ret ) {
					$ret = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s", $order_id ) );
					if ( $ret ) {
						$msg = __( "Order ($order_id) is deleted successfully", "wpdm-premium-packages" );
					}
				}

			} else if ( isset( $_GET['delete_confirm'] ) && $_GET['delete_confirm'] == 1 && wp_verify_nonce( wpdm_query_var( '_wpnonce' ), 'wpdmpp_bulk_delete_orders' ) ) {
				$order_ids = isset( $_GET['id'] ) && is_array( $_GET['id'] ) ? $_GET['id'] : array();
				if ( ! empty( $order_ids ) ) {
					$msg = "Selected order are deleted";
					foreach ( $order_ids as $key => $order_id ) {
						$order_id = sanitize_text_field( $order_id );
						$ret      = $wpdb->query(
							$wpdb->prepare( "DELETE FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s", $order_id ) );
						if ( $ret ) {
							$ret = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}ahm_order_items WHERE oid = %s", $order_id ) );
							//if ($ret) $msg[0] = "Selected order are deleted";
						}
					}
				}
			} else if ( isset( $_GET['delete_all_by_payment_sts'] ) && $_GET['delete_all_by_payment_sts'] != "" && wp_verify_nonce( wpdm_query_var( '_wpnonce' ), 'wpdmpp_delete_by_status' ) ) {
				$payment_status = sanitize_text_field( $_GET['delete_all_by_payment_sts'] );

				$order_ids = $wpdb->get_results(
					$wpdb->prepare( "SELECT order_id FROM {$wpdb->prefix}ahm_orders WHERE payment_status = %s", $payment_status )
					, ARRAY_A );
				if ( $order_ids ) {
					foreach ( $order_ids as $row ) {
						$order_id = $row['order_id'];
						$ret      = $wpdb->query(
							$wpdb->prepare(
								"DELETE FROM {$wpdb->prefix}ahm_orders
							 WHERE order_id = %s",
								$order_id
							)
						);
						if ( $ret ) {

							$ret = $wpdb->query(
								$wpdb->prepare(
									"DELETE FROM {$wpdb->prefix}ahm_order_items
								 WHERE oid = %s",
									$order_id
								)
							);

							if ( $ret ) {
								$msg = "All orders with payment status <b>{$payment_status}</b> are deleted";
							}
						}
					}
				}
			}


			include( 'templates/orders/orders.php' );

		}

		function wpdmpp_license() {
			global $wpdb;
			$l = 30;
			$p = wpdm_query_var( 'paged', 'int' );
			$p = $p > 0 ? $p : 1;
			$s = ( $p - 1 ) * $l;

			if ( isset( $_GET['task'] ) && $_GET['task'] == 'NewLicense' ) {
				include( 'templates/new-license.php' );
			} else if ( isset( $_GET['task'] ) && $_GET['task'] == 'editlicense' ) {
				$lid = wpdm_query_var( 'id', 'int' );
				if ( isset( $_POST['do'] ) && $_POST['do'] == 'updatelicense' && current_user_can( 'manage_options' ) ) {
					\WPDM\__\__::isAuthentic('__suc', NONCE_KEY, 'manage_options', false);
					$license = wpdm_sanitize_array( $_POST['license'] );
					if ( isset( $license['domain'] ) && trim( $license['domain'] ) != '' ) {
						$license['domain'] = explode( "\n", $license['domain'] );
						$license['domain'] = array_map( 'sanitize_text_field', $license['domain'] );
						$license['domain'] = maybe_serialize( $license['domain'] );
					}
					if ( isset( $license['activation_date'] ) ) {
						$license['activation_date'] = strtotime( sanitize_text_field( $license['activation_date'] ) );
					}
					$wpdb->update( "{$wpdb->prefix}ahm_licenses", $license, array( 'id' => wpdm_query_var( 'lid', 'int' ) ) );
				}
				$license = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ahm_licenses WHERE id = %d", $lid ) );
				include( 'templates/edit-license.php' );
			} else {

				if ( isset( $_GET['task'] ) && $_GET['task'] == 'delete_selected' && wp_verify_nonce( wpdm_query_var( '_wpnonce' ), 'wpdmpp_delete_licenses' ) ) {

					if ( current_user_can( 'manage_options' ) && wpdm_query_var( 'id' ) ) {
						$ids = wpdm_query_var( 'id' );
						if ( is_array( $ids ) ) {
							$ids = array_map( 'absint', $ids );
							$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
							$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}ahm_licenses WHERE id IN ($placeholders)", $ids ) );
						}
					}
				}

				// Build WHERE clauses with prepared statements
				$where_clauses = array( '1=1' );
				$where_values = array();

				if ( wpdm_query_var( 'licenseno', 'txt' ) != '' ) {
					$where_clauses[] = "licenseno = %s";
					$where_values[] = wpdm_query_var( 'licenseno', 'txt' );
				}
				if ( wpdm_query_var( 'oid', 'txt' ) != '' ) {
					$where_clauses[] = "oid = %s";
					$where_values[] = wpdm_query_var( 'oid', 'txt' );
				}
				if ( wpdm_query_var( 'link', 'txt' ) != '' ) {
					$where_clauses[] = "domain LIKE %s";
					$where_values[] = '%' . $wpdb->esc_like( wpdm_query_var( 'link', 'txt' ) ) . '%';
				}

				$where_sql = implode( ' AND ', $where_clauses );

				if ( ! empty( $where_values ) ) {
					$t = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}ahm_licenses WHERE {$where_sql}", $where_values ) );
					$where_values[] = $s;
					$where_values[] = $l;
					$licenses = $wpdb->get_results( $wpdb->prepare( "SELECT l.*, f.post_title AS productname FROM {$wpdb->prefix}ahm_licenses l, {$wpdb->prefix}posts f WHERE l.pid = f.ID AND {$where_sql} ORDER BY id DESC LIMIT %d, %d", $where_values ) );
				} else {
					$t = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ahm_licenses" );
					$licenses = $wpdb->get_results( $wpdb->prepare( "SELECT l.*, f.post_title AS productname FROM {$wpdb->prefix}ahm_licenses l, {$wpdb->prefix}posts f WHERE l.pid = f.ID ORDER BY id DESC LIMIT %d, %d", $s, $l ) );
				}

				include( "templates/manage-license.php" );
			}
		}

		function wpdmpp_all_coupons() {
			switch ( wpdm_query_var( 'task', 'txt' ) ) {
				case 'new_coupon':

					include "templates/new-coupon.php";
					break;
				case 'edit_coupon':
					$coupon = \WPDMPP\Libs\CouponCodes::get( wpdm_query_var( 'ID', 'int' ) );

					include "templates/new-coupon.php";
					break;
				default:
					include "templates/coupon-codes.php";
					break;
			}
		}

		/**
		 * payouts section
		 */
		function wpdmpp_all_payouts() {
			include "templates/payouts.php";
		}

		function wpdmpp_customers() {
			$tabs['profile'] = [
				'name'     => esc_attr__( 'Profile', 'wpdm-premium-packages' ),
				'callback' => [ $this, 'customer_profile' ]
			];
			$tabs            = apply_filters( "wpdmpp_customer_profile_admin_tab_content", $tabs );
			$tab             = wpdm_query_var( 'view', 'txt' );
			$tab             = sanitize_key( $tab );
			if ( isset( $tabs[ $tab ] ) ) {
				include __DIR__ . '/templates/customer-profile.php';
			} else {
				include __DIR__ . "/templates/customers.php";
			}
		}

		function customer_profile() {
			include __DIR__ . '/templates/customer-purchases.php';
		}

	}

endif;

new WPDMPPAdminMenus();
