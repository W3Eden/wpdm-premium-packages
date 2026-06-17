<?php
if(!defined('ABSPATH')) die('Dream more!');
use WPDMPP\UI\Icons;


global $wpdb;

// Build query conditions safely
$qry = array();

if ( wpdm_query_var( 'oid', 'txt' ) != '' ) {
	$qry[] = $wpdb->prepare( "order_id = %s", wpdm_query_var( 'oid', 'txt' ) );
}
if ( wpdm_query_var( 'customer', 'txt' ) != '' ) {
	$customer = wpdm_query_var( 'customer', 'txt' );
	if ( is_email( $customer ) ) {
		$customer = email_exists( $customer );
	}
	$qry[] = $wpdb->prepare( "uid = %d", absint( $customer ) );
}
if ( wpdm_query_var( 'ost', 'txt' ) != 'Expiring' ) {
	if ( wpdm_query_var( 'ost', 'txt' ) != '' ) {
		$qry[] = $wpdb->prepare( "order_status = %s", wpdm_query_var( 'ost', 'txt' ) );
	}
	if ( wpdm_query_var( 'pst', 'txt' ) != '' ) {
		$qry[] = $wpdb->prepare( "payment_status = %s", wpdm_query_var( 'pst', 'txt' ) );
	}

	$sdate_input = wpdm_query_var( 'sdate', 'txt' );
	$edate_input = wpdm_query_var( 'edate', 'txt' );
	if ( $sdate_input != '' || $edate_input != '' ) {
		$edate_input = $edate_input ? $edate_input : $sdate_input;
		$sdate_input = $sdate_input ? $sdate_input : $edate_input;
		$sdate       = strtotime( sanitize_text_field( $sdate_input ) );
		$edate       = strtotime( sanitize_text_field( $edate_input ) );
		if ( $sdate && $edate ) {
			$qry[] = $wpdb->prepare( "(`date` >= %d AND `date` <= %d)", $sdate, $edate );
		}
	}
} else {
	$qry[] = "order_status = 'Completed'";
	$sdate = wpdm_query_var( 'sdate', 'txt' ) != '' ? strtotime( wpdm_query_var( 'sdate', 'txt' ) ) : time();
	$edate = wpdm_query_var( 'edate', 'txt' ) != '' ? strtotime( wpdm_query_var( 'edate', 'txt' ) ) : strtotime( "+7 days" );
	$sdate = $sdate ?: time();
	$edate = $edate ?: strtotime( "+7 days" );
	$qry[] = $wpdb->prepare( "(`expire_date` >= %d AND `expire_date` <= %d)", $sdate, $edate );
}

if ( ! empty( $qry ) ) {
	$qry = "WHERE " . implode( " AND ", $qry );
} else {
	$qry = "";
}

// Whitelist allowed order by columns to prevent SQL injection
$allowed_orderby = array( 'date', 'expire_date', 'order_id', 'total', 'uid', 'order_status', 'payment_status' );
$orderby_input = wpdm_query_var( 'orderby', 'txt' );
if ( $orderby_input != '' && in_array( $orderby_input, $allowed_orderby, true ) ) {
	$orderby = $orderby_input;
	$_order  = wpdm_query_var( 'order', 'txt' ) === 'asc' ? 'ASC' : 'DESC';
	$qry     = $qry . " ORDER BY `{$orderby}` {$_order}";
} else {
	$qry = "$qry ORDER BY `date` DESC";
}

$t      = $orderObj->totalOrders( $qry );
$orders = $orderObj->GetAllOrders( $qry, $s, $l );

// Any active filter? The global stats cards/totals don't reflect a filtered
// result set, so they are hidden whenever a filter is applied.
$has_filter = wpdm_query_var( 'oid', 'txt' ) !== ''
	|| wpdm_query_var( 'customer', 'txt' ) !== ''
	|| wpdm_query_var( 'ost', 'txt' ) !== ''
	|| wpdm_query_var( 'pst', 'txt' ) !== ''
	|| wpdm_query_var( 'sdate', 'txt' ) !== ''
	|| wpdm_query_var( 'edate', 'txt' ) !== '';

$osi = array('Pending'=>'ellipsis','Processing'=>'clock','Completed'=>'check','Cancelled'=>'close','Refunded'=>'redo','Expired' => 'times-circle','Gifted' => 'gift','Disputed'=>'info-circle');
if(!wpdm_query_var('customer', 'txt') && !wpdm_query_var('oid', 'txt')) {
	// Cache key based on current date (refreshes daily at minimum)
	$cache_key = 'wpdmpp_order_stats_' . wp_date( 'Y-m-d-H' );
	$stats = get_transient( $cache_key );

	if ( false === $stats ) {
		$sdatet = strtotime( wp_date( "Y-m-d" ) . " 00:00:00" );
		$edatet = strtotime( wp_date( "Y-m-d" ) . " 23:59:59" );

		// Single optimized query for all order stats (replaces 5 separate queries)
		$order_stats = $wpdb->get_row( $wpdb->prepare( "
			SELECT
				SUM(CASE WHEN payment_status IN ('Completed', 'Expired') THEN total ELSE 0 END) AS completed_sales,
				SUM(CASE WHEN payment_status IN ('Completed', 'Expired') THEN 1 ELSE 0 END) AS completed_orders,
				SUM(CASE WHEN payment_status = 'Expired' THEN total ELSE 0 END) AS expired_sales,
				SUM(CASE WHEN payment_status = 'Expired' THEN 1 ELSE 0 END) AS expired_orders,
				SUM(CASE WHEN payment_status = 'Refunded' THEN total ELSE 0 END) AS refunded_sales,
				SUM(CASE WHEN payment_status = 'Refunded' THEN 1 ELSE 0 END) AS refunded_orders,
				SUM(CASE WHEN payment_status = 'Processing' THEN total ELSE 0 END) AS abandoned_sales,
				SUM(CASE WHEN payment_status = 'Processing' THEN 1 ELSE 0 END) AS abandoned_orders,
				SUM(CASE WHEN payment_status = 'Completed' AND `date` >= %d AND `date` <= %d THEN total ELSE 0 END) AS newtoday_sales,
				SUM(CASE WHEN payment_status = 'Completed' AND `date` >= %d AND `date` <= %d THEN 1 ELSE 0 END) AS newtoday_orders
			FROM {$wpdb->prefix}ahm_orders
		", $sdatet, $edatet, $sdatet, $edatet ) );

		// Separate query for renews (different table)
		$renew_stats = $wpdb->get_row( $wpdb->prepare( "
			SELECT
				SUM(total) AS allrenews_sales,
				COUNT(total) AS allrenews_orders,
				SUM(CASE WHEN `date` >= %d AND `date` <= %d THEN total ELSE 0 END) AS renewtoday_sales,
				SUM(CASE WHEN `date` >= %d AND `date` <= %d THEN 1 ELSE 0 END) AS renewtoday_orders
			FROM {$wpdb->prefix}ahm_order_renews
		", $sdatet, $edatet, $sdatet, $edatet ) );

		// Structure results for compatibility
		$stats = array(
			'completed'  => (object) array( 'sales' => $order_stats->completed_sales, 'orders' => $order_stats->completed_orders ),
			'expired'    => (object) array( 'sales' => $order_stats->expired_sales, 'orders' => $order_stats->expired_orders ),
			'refunded'   => (object) array( 'sales' => $order_stats->refunded_sales, 'orders' => $order_stats->refunded_orders ),
			'abandoned'  => (object) array( 'sales' => $order_stats->abandoned_sales, 'orders' => $order_stats->abandoned_orders ),
			'allrenews'  => (object) array( 'sales' => $renew_stats->allrenews_sales, 'orders' => $renew_stats->allrenews_orders ),
			'newtoday'   => (object) array( 'sales' => $order_stats->newtoday_sales, 'orders' => $order_stats->newtoday_orders ),
			'renewtoday' => (object) array( 'sales' => $renew_stats->renewtoday_sales, 'orders' => $renew_stats->renewtoday_orders ),
		);

		// Cache for 5 minutes
		set_transient( $cache_key, $stats, 5 * MINUTE_IN_SECONDS );
	}

	// Extract for template compatibility
	$completed  = $stats['completed'];
	$expired    = $stats['expired'];
	$refunded   = $stats['refunded'];
	$abandoned  = $stats['abandoned'];
	$allrenews  = $stats['allrenews'];
	$newtoday   = $stats['newtoday'];
	$renewtoday = $stats['renewtoday'];
}

// Build safe IN clause for order IDs
$renews = array();
if ( ! empty( $orders ) ) {
	$order_ids = array();
	foreach ( $orders as $order ) {
		$order_ids[] = sanitize_text_field( $order->order_id );
	}
	if ( ! empty( $order_ids ) ) {
		$placeholders = implode( ', ', array_fill( 0, count( $order_ids ), '%s' ) );
		$renews = $wpdb->get_results( $wpdb->prepare( "SELECT COUNT(*) AS renew_cycle, order_id FROM {$wpdb->prefix}ahm_order_renews WHERE order_id IN ($placeholders) GROUP BY order_id", $order_ids ) );
	}
}
$renew_cycle = array();
foreach ($renews as $renew){
	$renew_cycle[$renew->order_id] = $renew->renew_cycle;
}
?>
<div class="order summery row">
<?php if(!$has_filter) { ?>
                <div class="col-lg-2 col-md-4">
                    <div class="panel panel-default text-center">
                        <div class="panel-heading"><?php echo __( "Completed Orders", WPDMPP_TEXT_DOMAIN ); ?></div>
<div class="panel-body"><h3 class="color-green"><?php echo wpdmpp_price_format($completed->sales, true, true); ?>/<?php echo $completed->orders; ?></h3></div>
</div>
</div>
    <div class="col-lg-2 col-md-4">
        <div class="panel panel-default text-center">
            <div class="panel-heading"><?php echo __( "Renewed Orders", WPDMPP_TEXT_DOMAIN ) ?></div>
            <div class="panel-body"><h3 class="color-blue"><?php echo wpdmpp_price_format($allrenews->sales, true, true); ?>/<?php echo $allrenews->orders; ?></h3></div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4">
        <div class="panel panel-default text-center">
            <div class="panel-heading"><?php echo __( "New Orders Today", WPDMPP_TEXT_DOMAIN ) ?></div>
            <div class="panel-body"><h3 class="color-blue"><?php echo wpdmpp_price_format($newtoday->sales, true, true); ?>/<?php echo $newtoday->orders; ?></h3></div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4">
        <div class="panel panel-default text-center">
            <div class="panel-heading"><?php echo __( "Renewed Orders Today", WPDMPP_TEXT_DOMAIN ) ?></div>
            <div class="panel-body"><h3 class="color-blue"><?php echo wpdmpp_price_format(@$renewtoday->sales, true, true); ?>/<?php echo (int)@$renewtoday->orders; ?></h3></div>
        </div>
    </div>
<div class="col-lg-2 col-md-4">
	<div class="panel panel-default text-center">
		<div class="panel-heading"><?php echo __( "Refunded Orders", WPDMPP_TEXT_DOMAIN ); ?></div>
		<div class="panel-body"><h3 class="color-red"><?php echo wpdmpp_price_format($refunded->sales, true, true); ?>/<?php echo $refunded->orders; ?></h3></div>
	</div>
</div>
<div class="col-lg-2 col-md-4">
	<div class="panel panel-default text-center">
		<div class="panel-heading"><?php echo __( "Expired Orders", WPDMPP_TEXT_DOMAIN ); ?></div>
		<div class="panel-body">

			<h3 class="color-purple">
				<?php echo wpdmpp_price_format($expired->sales, true, true); ?>/<?php echo $expired->orders; ?>
			</h3>
		</div>
	</div>


</div>
    <?php } ?>
<div class="clear"></div>
<div class="col-md-12">
	<form method="get" action="" id="order-search">

		<input type="hidden" name="post_type" value="wpdmpro">
		<input type="hidden" name="page" value="orders">
		<div class="panel panel-default">
			<div class="panel-body">
				<div class="row">
					<div class="col-md-2"><select class="select-action form-control wpdm-custom-select" name="ost">
							<option value=""><?php _e('Order status:','wpdm-premium-packages'); ?></option>
							<option value="Pending" <?php if(isset($_REQUEST['ost'])) echo $_REQUEST['ost']=='Pending'?'selected=selected':''; ?>>Pending</option>
							<option value="Processing" <?php if(isset($_REQUEST['ost'])) echo $_REQUEST['ost']=='Processing'?'selected=selected':''; ?>>Processing</option>
							<option value="Completed" <?php if(isset($_REQUEST['ost'])) echo $_REQUEST['ost']=='Completed'?'selected=selected':''; ?>>Completed</option>
							<option value="Cancelled" <?php if(isset($_REQUEST['ost'])) echo $_REQUEST['ost']=='Cancelled'?'selected=selected':''; ?>>Cancelled</option>
							<option value="Expiring" <?php if(isset($_REQUEST['ost'])) echo $_REQUEST['ost']=='Expiring'?'selected=selected':''; ?>>Expiring ( On Selected Period )</option>
						</select></div>
					<div class="col-md-2"><select class="select-action form-control wpdm-custom-select" name="pst">
							<option value=""><?php _e('Payment status:','wpdm-premium-packages'); ?></option>
							<option value="Pending" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Pending'?'selected=selected':''; ?>>Pending</option>
							<option value="Processing" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Processing'?'selected=selected':''; ?>>Processing</option>
							<option value="Completed" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Completed'?'selected=selected':''; ?>>Completed</option>
							<option value="Bonus" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Bonus'?'selected=selected':''; ?>>Bonus</option>
							<option value="Gifted" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Gifted'?'selected=selected':''; ?>>Gifted</option>
							<option value="Cancelled" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Cancelled'?'selected=selected':''; ?>>Cancelled</option>
							<option value="Disputed" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Disputed'?'selected=selected':''; ?>>Disputed</option>
							<option value="Refunded" <?php if(isset($_REQUEST['pst'])) echo $_REQUEST['pst']=='Refunded'?'selected=selected':''; ?>>Refunded</option>
						</select></div>
					<div class="col-md-1"><input  class="form-control datep" type="text" placeholder="<?php _e("From Date","wpdm-premium-packages");?>" name="sdate" value="<?php if(isset($_REQUEST['sdate'])) echo esc_attr($_REQUEST['sdate']); ?>"></div>
					<div class="col-md-1"><input  class="form-control datep" type="text" placeholder="<?php _e("To Date","wpdm-premium-packages");?>" name="edate" value="<?php if(isset($_REQUEST['edate'])) echo esc_attr($_REQUEST['edate']); ?>"></div>
					<div class="col-md-2"><input  class="form-control" type="text" placeholder="<?php _e("Order ID","wpdm-premium-packages");?> " name="oid" value="<?php if(isset($_REQUEST['oid'])) echo esc_attr($_REQUEST['oid']); ?>"></div>
					<div class="col-md-2"><input  class="form-control" type="text" placeholder="<?php _e("Customer ID / Email / Username","wpdm-premium-packages");?> " name="customer" value="<?php if(isset($_REQUEST['customer'])) echo esc_attr($_REQUEST['customer']); ?>"></div>
					<div class="col-md-2"><button style="margin: 0" type="submit" class="btn btn-secondary btn-block" id="doaction" name="doaction"><?php echo Icons::get('search', 14); ?> <?php _e('Search','wpdm-premium-packages'); ?></button></div>
				</div>

			</div>
			<div class="panel-footer">
				<?php if(!$has_filter) { // Global completed-sales total only makes sense unfiltered. ?>
				<span class="pull-right color-green"> <b><?php _e("Total Sales:","wpdm-premium-packages");?> <?php echo wpdmpp_price_format($completed->sales, true, true); ?></b></span>
				<?php } ?>
				<b><?php echo number_format_i18n($t); ?> <?php _e("order(s) found","wpdm-premium-packages");?></b>
			</div>
		</div>
	</form>
	<div class="clear"></div>
	<form method="get" action="<?php echo admin_url('/edit.php'); ?>" id="orders-form">
		<input type="hidden" name="post_type" value="wpdmpro">
		<input type="hidden" name="page" value="orders">

		<?php if(wpdm_query_var('ost') == 'Expiring'){ ?>
			<div class="panel panel-default">
				<div class="panel-body">
					<ul>
						<li><input type="checkbox" checked="checked" disabled="disabled" style="margin: 0"> Update order status to expired</li>
						<li><input type="checkbox" checked="checked" disabled="disabled" style="margin: 0"> Send email notification to customers</li>
					</ul>
				</div>
				<div class="panel-footer">
					<a href="#" class="btn btn-primary" id="expire-orders">Execute</a>
				</div>
			</div>
		<?php } ?>

		<style>
			.wpdmpp-orders-tablewrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
			/* Mobile card list (Vue-rendered) — hidden on desktop */
			#wpdmpp-orders-mobile { display: none; }
			.wpmo-list { display: flex; flex-direction: column; gap: 12px; }
			.wpmo-card { background: var(--color-bg-card, #fff); border: 1px solid var(--color-border, #e2e8f0); border-radius: 10px; padding: 14px 16px; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
			.wpmo-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
			.wpmo-card__id { font-size: 15px; font-weight: 700; text-decoration: none; }
			.wpmo-amount { font-size: 18px; font-weight: 700; color: var(--color-text, #1e293b); margin-bottom: 12px; }
			.wpmo-via { font-size: 12px; font-weight: 400; color: var(--color-muted, #64748b); }
			.wpmo-meta { display: flex; flex-direction: column; gap: 9px; padding-top: 10px; border-top: 1px solid var(--color-border, #f1f5f9); }
			.wpmo-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; font-size: 13px; line-height: 1.4; }
			.wpmo-k { color: var(--color-muted, #64748b); font-weight: 600; flex: 0 0 auto; }
			.wpmo-v { text-align: right; color: var(--color-text, #1e293b); word-break: break-word; min-width: 0; }
			.wpmo-v a { word-break: break-all; }
			.wpmo-on { color: var(--color-success, #10b981); font-weight: 600; }
			.wpmo-off { color: var(--color-muted, #94a3b8); }
			.wpmo-pill { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; background: rgba(var(--color-primary-rgb, 99,102,241), .12); color: var(--color-primary, #6366f1); white-space: nowrap; }
			.wpmo-pill--completed { background: rgba(16,185,129,.14); color: var(--color-success, #10b981); }
			.wpmo-pill--processing, .wpmo-pill--pending { background: rgba(245,158,11,.16); color: #b45309; }
			.wpmo-pill--cancelled, .wpmo-pill--refunded, .wpmo-pill--failed { background: rgba(239,68,68,.14); color: var(--color-danger, #ef4444); }
			.wpmo-pill--expired { background: rgba(59,130,246,.14); color: var(--color-info, #3b82f6); }
			.wpmo-view { display: block; text-align: center; margin-top: 14px; padding: 9px 16px; border-radius: 8px; background: var(--color-primary, #6366f1); color: #fff !important; font-weight: 600; text-decoration: none; }
			.wpmo-empty { padding: 30px; text-align: center; color: var(--color-muted, #64748b); }

			@media screen and (max-width: 782px) {
				/* Vue mounted: swap the table for the card list */
				.wpdmpp-orders-responsive.is-vue-ready .wpdmpp-orders-tablewrap { display: none; }
				.wpdmpp-orders-responsive.is-vue-ready #wpdmpp-orders-mobile { display: block; }

				/* Fallback when Vue is unavailable: stacked table */
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp thead,
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp tfoot { display: none; }
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp tbody,
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp tr,
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp td,
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp th { display: block; width: 100% !important; box-sizing: border-box; }
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp tr { margin: 0 0 14px; padding: 6px 14px; border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; background: var(--color-bg-card, #fff); }
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp td,
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp th.check-column { display: flex; align-items: center; justify-content: space-between; gap: 12px; text-align: right; padding: 9px 0; border-bottom: 1px solid var(--color-border, #f1f5f9); }
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp tr td:last-child { border-bottom: 0; }
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp td::before,
				.wpdmpp-orders-responsive:not(.is-vue-ready) .table-wpdmpp th.check-column::before { content: attr(data-label); font-weight: 600; color: var(--color-muted, #64748b); text-align: left; margin-right: auto; }
			}
		</style>
		<div class="wpdmpp-orders-responsive">
		<div class="panel panel-default wpdmpp-orders-tablewrap">
			<table cellspacing="0" class="table table-striped table-wpdmpp">
				<thead>
				<tr>
					<th style="width: 40px" class="manage-column column-cb check-column" id="cb" scope="col"><input type="checkbox"></th>
					<th style="width: 40px" class="manage-column" id="media" scope="col">
						<span class="ttip" title="<?php _e("Order Status","wpdm-premium-packages");?>"><?php echo Icons::statusBadge('shopping-cart', ''); ?></span>
					</th>
					<th style="" class="manage-column" id="media" scope="col"><?php _e("Order","wpdm-premium-packages");?></th>
					<th style="width: 40px" class="manage-column" id="media" scope="col">
						<span class="ttip" title="<?php _e("Payment Status","wpdm-premium-packages");?>"><?php echo Icons::statusBadge('money-bill', ''); ?></span>
					</th>
					<th style="width: 150px" class="manage-column" id="author" scope="col"><?php _e("Total","wpdm-premium-packages");?></th>
					<th style="" class="manage-column" id="author" scope="col"><?php _e("Customer","wpdm-premium-packages");?></th>
					<th style="width: 200px" class="manage-column column-parent" id="parent" scope="col"><?php _e("Order Date","wpdm-premium-packages");?></th>
					<th style="" class="manage-column" id="parent" scope="col"><?php _e("Renew Cycle","wpdm-premium-packages");?></th>
					<th style="" class="manage-column" id="parent" scope="col"><a href="edit.php?post_type=wpdmpro&page=orders&paged=<?php echo wpdm_query_var('paged') ?>&orderby=expire_date&order=<?php echo wpdm_query_var('order') == 'asc'?'desc':'asc';  ?>"><?php _e("Expire Date","wpdm-premium-packages");?> <?php if(wpdm_query_var('order') == 'desc') echo '&#9660;'; if(wpdm_query_var('order') == 'asc') echo '&#9650;';  ?></a></th>
					<th style="width: 40px" class="manage-column" id="parent" scope="col">
						<span class="ttip" title="<?php _e('Item Download Status','wpdm-premium-packages'); ?>"><?php echo Icons::statusBadge('download', ''); ?></span>
					</th>
					<th style="width: 40px" class="manage-column" id="parent" scope="col">
						<span class="ttip" title="<?php _e('Auto Renew Status','wpdm-premium-packages'); ?>"><?php echo Icons::statusBadge('sync', ''); ?></span>
					</th>
					<?php do_action("wpdmpp_orders_custom_column_th"); ?>
				</tr>
				</thead>

				<tfoot>
				<tr>
					<th style="" class="manage-column column-cb check-column" id="cb" scope="col"><input type="checkbox"></th>
					<th style="" class="manage-column" id="media" scope="col" title="<?php _e("Order Status","wpdm-premium-packages");?>">
						<?php echo Icons::statusBadge('shopping-cart', ''); ?>
					</th>
					<th style="" class="manage-column" id="media" scope="col"><?php _e("Order","wpdm-premium-packages");?></th>
					<th style="width: 40px" class="manage-column" id="media" scope="col" title="<?php _e("Payment Status","wpdm-premium-packages");?>">
						<?php echo Icons::statusBadge('money-bill', ''); ?>
					</th>
					<th style="" class="manage-column" id="author" scope="col"><?php _e("Total","wpdm-premium-packages");?></th>
					<th style="" class="manage-column " id="author" scope="col"><?php _e("Customer","wpdm-premium-packages");?></th>
					<th style="" class="manage-column" id="parent" scope="col"><?php _e("Order Date","wpdm-premium-packages");?></th>
					<th style="" class="manage-column" id="parent" scope="col"><?php _e("Renew Cycle","wpdm-premium-packages");?></th>
					<th style="" class="manage-column" id="parent" scope="col"><?php _e("Expire Date","wpdm-premium-packages");?></th>
					<th style="width: 40px" class="manage-column" id="parent" scope="col">
						<span class="ttip" title="<?php _e('Item Download Status','wpdm-premium-packages'); ?>"><?php echo Icons::statusBadge('download', ''); ?></span>
					</th>
					<th style="width: 40px" class="manage-column" id="parent" scope="col">
						<span class="ttip" title="<?php _e('Auto Renew Status','wpdm-premium-packages'); ?>"><?php echo Icons::statusBadge('sync', ''); ?></span>
					</th>
					<?php do_action("wpdmpp_orders_custom_column_th"); ?>
				</tr>
				</tfoot>

				<tbody class="list:post" id="the-list">
				<?php
				$z = 'alternate';
				$mobile_orders = array();
				foreach($orders as $order) {
					//$o = new \WPDMPP\Libs\Order();
					//echo $o->calcOrderTotal($order->order_id);
					//echo "<pre>".print_r($order, 1);die();
					$user_info = get_userdata($order->uid);
					$z = $z == 'alternate' ? '' : 'alternate';
					$currency = maybe_unserialize($order->currency);
					$currency = is_array($currency) && isset($currency['sign'])?$currency['sign']:'$';
					$citems = maybe_unserialize($order->cart_data);
					$sbilling =  array
					(
						'first_name' => '',
						'last_name' => '',
						'company' => '',
						'address_1' => '',
						'address_2' => '',
						'city' => '',
						'postcode' => '',
						'country' => '',
						'state' => '',
						'email' => '',
						'order_email' => '',
						'phone' => ''
					);
					$billing = unserialize($order->billing_info);
					$billing = shortcode_atts($sbilling, $billing);
					$items = 0;
					if(is_array($citems)){
						foreach($citems as $ci){
							$items += (int)wpdm_valueof($ci,'quantity');
						}}
					$oitems = maybe_unserialize($order->cart_data);
					$product_name = array();
					if(is_array($oitems)) {
						foreach ($oitems as $oitem) {
							$product_name[] = wpdm_valueof($oitem, 'product_title', wpdm_valueof($oitem, 'post_title'));
						}
					}
					$product_names = implode(", ", $product_name);
					$_product_name = (isset($product_name[0])) ? $product_name[0] : '';
					$order_title = $order->title ? $order->title : $_product_name;
					if($order->expire_date == 0)
						$order->expire_date = $order->date + (get_wpdmpp_option('order_validity_period', 365) * 86400);

					$mobile_orders[] = array(
						'id'             => $order->order_id,
						'view_url'       => admin_url( 'edit.php?post_type=wpdmpro&page=orders&task=vieworder&id=' . rawurlencode( $order->order_id ) ),
						'order_status'   => $order->order_status,
						'payment_status' => $order->payment_status,
						'total'          => wpdmpp_price_format( $order->total, true, true ),
						'payment_method' => str_replace( 'WPDM_', '', $order->payment_method ),
						'items'          => (int) $items,
						'products'       => $product_names,
						'customer'       => is_object( $user_info ) ? $user_info->display_name : trim( $billing['first_name'] . ' ' . $billing['last_name'] ),
						'email'          => is_object( $user_info ) ? $user_info->user_email : $billing['order_email'],
						'order_date'     => wp_date( get_option('date_format') . ' ' . get_option('time_format'), $order->date ),
						'expire_date'    => wp_date( get_option('date_format') . ' ' . get_option('time_format'), $order->expire_date ),
						'renew_cycle'    => isset( $renew_cycle[ $order->order_id ] ) ? sprintf( __( "%d time(s)", 'wpdm-premium-packages' ), $renew_cycle[ $order->order_id ] ) : __( 'First Purchase', 'wpdm-premium-packages' ),
						'downloaded'     => (int) $order->download,
						'auto_renew'     => (int) $order->auto_renew,
					);

					?>
					<tr class="<?php echo wpdm_query_var('focus') === $order->order_id ? 'row-focus' : '' ?>">
						<th class="check-column" scope="row" data-label="<?php esc_attr_e('Select','wpdm-premium-packages'); ?>"><input type="checkbox" class="cboid" value="<?php echo $order->order_id; ?>" name="id[]"></th>
						<td class="" data-label="<?php esc_attr_e('Status','wpdm-premium-packages'); ?>">
						    <?php echo Icons::statusBadge($osi[$order->order_status], 'oa-' . $order->order_status . ' ttip', 14); ?>
						</td>
						<td class="" data-label="<?php esc_attr_e('Order','wpdm-premium-packages'); ?>">
							<strong>
								<a title="<?php echo __( "View Order Details", WPDMPP_TEXT_DOMAIN ) ?>" href="edit.php?post_type=wpdmpro&page=orders&task=vieworder&id=<?php echo $order->order_id; ?>"><?php echo $order->order_id; ?></a>
							</strong><br/>
							<small class="text-muted">
								<span class="ttip" style="color: var(--color-info);" title="<?php echo $product_names; ?>"><?php echo Icons::get('list', 14); ?></span> <?php echo $items; ?> <?php $items > 1 ? _e("items","wpdm-premium-packages"):_e("item","wpdm-premium-packages");?>
								<?php if($order->trans_id !== '') { ?><span class="ttip" title="<?php echo __( "Transaction ID", WPDMPP_TEXT_DOMAIN ) ?>"><span style="color: var(--color-primary);margin-left: 5px"><?php echo Icons::get('bullseye', 14); ?></span> <?php echo apply_filters("wpdmpp_admin_order_details_trans_id", $order->trans_id, $order->payment_method); ?></span><?php } ?>
							</small>
						</td>
						<td class="" data-label="<?php esc_attr_e('Payment','wpdm-premium-packages'); ?>">
						    <?php echo Icons::statusBadge($osi[$order->payment_status], 'oa-' . $order->payment_status . ' ttip', 14); ?>
						</td>
						<td class="" data-label="<?php esc_attr_e('Total','wpdm-premium-packages'); ?>"><strong><?php echo wpdmpp_price_format($order->total,true, true); ?></strong><br/>
							<small class="note"><?php _e('via','wpdm-premium-packages'); echo " ".str_replace("WPDM_", "", $order->payment_method); ?></small>
						</td>
						<td class="" data-label="<?php esc_attr_e('Customer','wpdm-premium-packages'); ?>">
							<?php if(is_object($user_info)){ ?>
								<b><a href="edit.php?post_type=wpdmpro&page=customers&view=profile&id=<?php echo $user_info->ID; ?>"><?php echo $user_info->display_name; ?></a></b>
								<a class="text-filter" title="<?php _e('All orders placed by this customer','wpdm-premium-packages'); ?>" href="edit.php?post_type=wpdmpro&page=orders&customer=<?php echo $user_info->ID; ?>&focus=<?php echo $order->order_id ?>"><?php echo Icons::get('search', 14); ?></a><br/>
								<a href="mailto:<?php echo $user_info->user_email; ?>"><?php echo $user_info->user_email; ?></a>
							<?php } else { ?>
								<b><?php echo $billing['first_name'].' '.$billing['last_name']; ?></b>
								<a class="text-filter" href="edit.php?post_type=wpdmpro&page=orders&customer=<?php echo $billing['order_email']; ?>"><?php echo Icons::get('search', 14); ?></a><br/>
								<a href="mailto:<?php echo $billing['order_email']; ?>"><?php echo $billing['order_email']; ?></a>
							<?php }?>
						</td>
						<td class="" data-label="<?php esc_attr_e('Order Date','wpdm-premium-packages'); ?>"><?php echo wp_date(get_option('date_format'). " "  .get_option('time_format'),$order->date); ?></td>
						<td class="" data-label="<?php esc_attr_e('Renew Cycle','wpdm-premium-packages'); ?>"><?php echo isset($renew_cycle[$order->order_id])?sprintf(__("%d time(s)", 'wpdm-premium-packages'), $renew_cycle[$order->order_id]):__('First Purchase', 'wpdm-premium-packages'); ?></td>
						<td class="" data-label="<?php esc_attr_e('Expire Date','wpdm-premium-packages'); ?>"><?php echo wp_date(get_option('date_format'). " "  .get_option('time_format'),$order->expire_date); ?></td>
						<td class="" data-label="<?php esc_attr_e('Downloaded','wpdm-premium-packages'); ?>">
							<?php echo Icons::statusBadge($order->download==0?'toggle-off':'toggle-on', 'download-'.($order->download==0?'off':'on').' ttip', 14); ?>
						</td>
						<td class="" data-label="<?php esc_attr_e('Auto Renew','wpdm-premium-packages'); ?>">
							<a href="#" class="auto-renew-order" data-order="<?php echo $order->order_id; ?>">
								<?php echo Icons::statusBadge($order->auto_renew==1?'check':'close', 'renew-'.($order->auto_renew==0?'cancelled':'active'), 14); ?>
							</a>
						</td>
						<?php do_action("wpdmpp_orders_custom_column_td", $order); ?>
					</tr>
				<?php } ?>
				</tbody>
			</table>
		</div>
		<div id="wpdmpp-orders-mobile"></div>
		</div><!-- /.wpdmpp-orders-responsive -->
		<script>
			window.wpdmppOrdersData = <?php echo wp_json_encode( array(
				'items' => $mobile_orders,
				'l10n'  => array(
					'customer'   => __( 'Customer', 'wpdm-premium-packages' ),
					'payment'    => __( 'Payment', 'wpdm-premium-packages' ),
					'items'      => __( 'Items', 'wpdm-premium-packages' ),
					'order_date' => __( 'Order Date', 'wpdm-premium-packages' ),
					'expire'     => __( 'Expire Date', 'wpdm-premium-packages' ),
					'renew'      => __( 'Renew Cycle', 'wpdm-premium-packages' ),
					'auto_renew' => __( 'Auto Renew', 'wpdm-premium-packages' ),
					'downloaded' => __( 'Downloaded', 'wpdm-premium-packages' ),
					'via'        => __( 'via', 'wpdm-premium-packages' ),
					'yes'        => __( 'Yes', 'wpdm-premium-packages' ),
					'no'         => __( 'No', 'wpdm-premium-packages' ),
					'view'       => __( 'View Order', 'wpdm-premium-packages' ),
					'empty'      => __( 'No orders found.', 'wpdm-premium-packages' ),
				),
			) ); ?>;
		</script>
		<script>
			(function () {
				var cfg = window.wpdmppOrdersData || { items: [], l10n: {} };
				if (typeof Vue === 'undefined' || !document.getElementById('wpdmpp-orders-mobile')) return;
				Vue.createApp({
					data: function () { return { orders: cfg.items || [], L: cfg.l10n || {} }; },
					methods: {
						pill: function (s) { return 'wpmo-pill--' + String(s || '').toLowerCase(); }
					},
					template:
						'<div class="wpmo-list">' +
						'  <p v-if="!orders.length" class="wpmo-empty">{{ L.empty }}</p>' +
						'  <div class="wpmo-card" v-for="o in orders" :key="o.id">' +
						'    <div class="wpmo-card__head">' +
						'      <a class="wpmo-card__id" :href="o.view_url">{{ o.id }}</a>' +
						'      <span class="wpmo-pill" :class="pill(o.order_status)">{{ o.order_status }}</span>' +
						'    </div>' +
						'    <div class="wpmo-amount">{{ o.total }} <span class="wpmo-via" v-if="o.payment_method">{{ L.via }} {{ o.payment_method }}</span></div>' +
						'    <div class="wpmo-meta">' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.customer }}</span><span class="wpmo-v"><template v-if="o.customer">{{ o.customer }}<br></template><a v-if="o.email" :href="\'mailto:\' + o.email">{{ o.email }}</a></span></div>' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.payment }}</span><span class="wpmo-pill" :class="pill(o.payment_status)">{{ o.payment_status }}</span></div>' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.items }}</span><span class="wpmo-v">{{ o.items }}</span></div>' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.order_date }}</span><span class="wpmo-v">{{ o.order_date }}</span></div>' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.expire }}</span><span class="wpmo-v">{{ o.expire_date }}</span></div>' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.renew }}</span><span class="wpmo-v">{{ o.renew_cycle }}</span></div>' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.auto_renew }}</span><span class="wpmo-v" :class="o.auto_renew ? \'wpmo-on\' : \'wpmo-off\'">{{ o.auto_renew ? L.yes : L.no }}</span></div>' +
						'      <div class="wpmo-row"><span class="wpmo-k">{{ L.downloaded }}</span><span class="wpmo-v" :class="o.downloaded ? \'wpmo-on\' : \'wpmo-off\'">{{ o.downloaded ? L.yes : L.no }}</span></div>' +
						'    </div>' +
						'    <a class="wpmo-view" :href="o.view_url">{{ L.view }}</a>' +
						'  </div>' +
						'</div>'
				}).mount('#wpdmpp-orders-mobile');
				var wrap = document.querySelector('.wpdmpp-orders-responsive');
				if (wrap) wrap.classList.add('is-vue-ready');
			})();
		</script>
		<?php

		$page_links = paginate_links( array(
			'base' => add_query_arg( 'paged', '%#%' ),
			'format' => '',
			'prev_text' => '&laquo;',
			'next_text' => '&raquo;',
			'total' => ceil($t/$l),
			'current' => $p
		));
		?>

		<div id="ajax-response"></div>

		<div class="tablenav">
			<?php
			if ( $page_links ) {
				?>
				<div class="tablenav-pages">
					<?php
					$paged = wpdm_query_var('paged');
					$paged = (int)$paged > 0?$paged:1;
					$page_links_text = sprintf( '<span class="displaying-num">' . __( 'Displaying %s&#8211;%s of %s' ) . '</span>%s',
						number_format_i18n( ( $paged - 1 ) * $l + 1 ),
						number_format_i18n( min( $paged * $l, $t ) ),
						number_format_i18n( $t ),
						$page_links
					);

					echo $page_links_text; ?>
				</div>
			<?php } ?>

			<div class="alignleft actions" style="height: 35px;"></div>


			<br class="clear">
		</div>

	</form>
</div>
<br class="clear">
</div>
