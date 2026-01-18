<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Verify nonce and capability for all payout operations
if ( isset($_POST['psub']) && wp_verify_nonce( wpdm_query_var('_wpdmpp_payout_nonce'), 'wpdmpp_payout_settings' ) && current_user_can( WPDM_ADMIN_CAP ) ) {
    update_option("wpdmpp_payout_duration", absint( $_POST['payout_duration']) );
}

if ( isset($_POST['csub']) && wp_verify_nonce( wpdm_query_var('_wpdmpp_payout_nonce'), 'wpdmpp_payout_settings' ) && current_user_can( WPDM_ADMIN_CAP ) ) {
    $comission_data = isset($_POST['comission']) && is_array($_POST['comission']) ? $_POST['comission'] : array();
    $comission_data = array_map('floatval', $comission_data);
    update_option("wpdmpp_user_comission", $comission_data);
}

if ( isset($_POST['pschange']) && wp_verify_nonce( wpdm_query_var('_wpdmpp_payout_nonce'), 'wpdmpp_payout_bulk' ) && current_user_can( WPDM_ADMIN_CAP ) ) {
    global $wpdb;
    $payout_status = isset($_POST['payout_status']) ? (int) $_POST['payout_status'] : -1;

    if ( $payout_status !== -1 && $payout_status !== 2 && isset($_POST['poutid']) && is_array($_POST['poutid']) ) {
        foreach ($_POST['poutid'] as $payout_id) {
            $payout_id = absint($payout_id);
            if ( $payout_id > 0 ) {
                $wpdb->update(
                    "{$wpdb->prefix}ahm_withdraws",
                    array( 'status' => $payout_status ),
                    array( 'ID' => $payout_id ),
                    array( '%d' ),
                    array( '%d' )
                );
            }
        }
    }

    if ( $payout_status === 2 && isset($_POST['poutid']) && is_array($_POST['poutid']) ) {
        foreach ($_POST['poutid'] as $payout_id) {
            $payout_id = absint($payout_id);
            if ( $payout_id > 0 ) {
                $wpdb->delete( "{$wpdb->prefix}ahm_withdraws", array( 'ID' => $payout_id ), array( '%d' ) );
            }
        }
    }
}

$payout_min_amount = get_option("wpdmpp_payout_min_amount", ['paypal' => 10, 'payoneer' => 50]);
$payout_duration = (int)get_option("wpdmpp_payout_duration", 0);
$comission = get_option("wpdmpp_user_comission");
?>


<div class="w3eden payout-entries">
    <?php
    $menus = [
        ['link' => "#all_payouts", "name" => __("All Payouts", "wpdm-premium-packages"), "active" => true, 'attrs' => ['data-toggle' => 'tab']],
        ['link' => "#dues", "name" => __("Dues", "wpdm-premium-packages"), "active" => false, 'attrs' => ['data-toggle' => 'tab']],
        ['link' => "#payout_settings", "name" => __("Payout Settings", "wpdm-premium-packages"), "active" => false, 'attrs' => ['data-toggle' => 'tab']],
    ];

    WPDM()->admin->pageHeader(esc_attr__( "Payouts", "wpdm-premium-packages" ), 'credit-card fas color-purple', $menus);
    ?>

    <div class="wpdm-admin-page-content" id="wpdm-wrapper-panel">

        <div class="tab-content panel-body">
            <div class="tab-pane active" id="all_payouts">
                <?php include_once("payout-all.php"); ?>
            </div>
            <div class="tab-pane" id="dues">
                <?php include_once("payout-dues.php"); ?>
            </div>
            <div class="tab-pane" id="payout_settings">
                <?php include_once("payout-settings.php"); ?>
            </div>
        </div>

</div>
</div>
<style>div.notice{ display: none; }</style>
