<?php
/**
 * Template for User Dashboard >> Downloads >> Coupon Codes submenu page
 *
 * @version     1.0.0
 */

if(!defined('ABSPATH')) die();
global $wpdb;
$limit  = 20;
$page   = wpdm_query_var('paged', 'int');
$page   = $page > 0 ? $page : 1;
$start  = ( $page - 1 ) * $limit;

// Base condition for completed/expired orders
$base_cond = "(o.order_status = 'Completed' OR o.order_status = 'Expired')";

$search = wpdm_query_var('search', 'txt');
$product_id = wpdm_query_var('product', 'int');

if(!empty($search)) {
    $search_escaped = '%' . $wpdb->esc_like($search) . '%';
    $search_id = absint($search);

    // Use prepared statement for search
    $sql = $wpdb->prepare(
        "SELECT DISTINCT o.uid FROM {$wpdb->prefix}ahm_orders o
         INNER JOIN {$wpdb->prefix}users u ON o.uid = u.ID
         WHERE {$base_cond}
         AND (u.user_login LIKE %s OR u.user_email LIKE %s OR u.user_nicename LIKE %s OR u.display_name LIKE %s OR u.ID = %d)
         ORDER BY o.uid DESC LIMIT %d, %d",
        $search_escaped, $search_escaped, $search_escaped, $search_escaped, $search_id, $start, $limit
    );
    $all_customers = $wpdb->get_results($sql);

    $count_sql = $wpdb->prepare(
        "SELECT COUNT(DISTINCT o.uid) FROM {$wpdb->prefix}ahm_orders o
         INNER JOIN {$wpdb->prefix}users u ON o.uid = u.ID
         WHERE {$base_cond}
         AND (u.user_login LIKE %s OR u.user_email LIKE %s OR u.user_nicename LIKE %s OR u.display_name LIKE %s OR u.ID = %d)",
        $search_escaped, $search_escaped, $search_escaped, $search_escaped, $search_id
    );
    $total_customers = $wpdb->get_var($count_sql);
} else if ($product_id > 0) {
    // Filter by product
    $sql = $wpdb->prepare(
        "SELECT DISTINCT o.uid FROM {$wpdb->prefix}ahm_orders o
         INNER JOIN {$wpdb->prefix}ahm_order_items oi ON o.order_id = oi.oid
         WHERE {$base_cond} AND oi.pid = %d
         ORDER BY o.uid DESC LIMIT %d, %d",
        $product_id, $start, $limit
    );
    $all_customers = $wpdb->get_results($sql);

    $count_sql = $wpdb->prepare(
        "SELECT COUNT(DISTINCT o.uid) FROM {$wpdb->prefix}ahm_orders o
         INNER JOIN {$wpdb->prefix}ahm_order_items oi ON o.order_id = oi.oid
         WHERE {$base_cond} AND oi.pid = %d",
        $product_id
    );
    $total_customers = $wpdb->get_var($count_sql);
} else {
    // No search/filter - get all customers
    $sql = $wpdb->prepare(
        "SELECT DISTINCT o.uid FROM {$wpdb->prefix}ahm_orders o
         WHERE {$base_cond}
         ORDER BY o.uid DESC LIMIT %d, %d",
        $start, $limit
    );
    $all_customers = $wpdb->get_results($sql);
    $total_customers = $wpdb->get_var("SELECT COUNT(DISTINCT o.uid) FROM {$wpdb->prefix}ahm_orders o WHERE {$base_cond}");
}

?>
<div class="w3eden payout-entries">
    <?php
    $menus = [
        ['link' => "edit.php?post_type=wpdmpro&page=customers", "name" => __("All Customers", "wpdm-premium-packages"), "active" => true],
    ];

    WPDM()->admin->pageHeader(esc_attr__( "Customers", "wpdm-premium-packages" ), 'user-graduate fas color-purple', $menus);
    ?>

    <div class="wpdm-admin-page-content" id="wpdm-wrapper-panel">

        <div class="panel-body">
            <form>
                <input type="hidden" name="post_type" value="wpdmpro" />
                <input type="hidden" name="page" value="customers" />
                <div class="input-group input-group-lg">
                    <?php if(wpdm_query_var('search')) {  ?>
                    <div class="input-group-addon">
                        <a href="edit.php?post_type=wpdmpro&page=customers"><?= esc_attr__( 'Clear Search', WPDMPP_TEXT_DOMAIN ) ?></a>
                    </div>
                    <?php } ?>
                    <input type="search" name="search" value="<?php echo esc_attr( wpdm_query_var('search', 'txt') ); ?>" class="form-control" placeholder="<?php echo esc_attr__( 'ID / Name / Username / Email ...', WPDMPP_TEXT_DOMAIN ); ?>">
                    <div class="input-group-btn">
                        <button type="submit" class="btn btn-secondary"><?= esc_attr__( 'Search Customer', WPDMPP_TEXT_DOMAIN ) ?></button>
                    </div>
                </div>
            </form>
            <br/>
            <div class="panel panel-default">
                <table class="table table-striped table-wpdmpp">
                    <thead>
                    <tr>
                        <th><?php _e("Name","wpdm-premium-packages");?></th>
                        <th><?php _e("Email","wpdm-premium-packages");?></th>
                        <th><?php _e("Signup Date","wpdm-premium-packages");?></th>
                        <th><?php _e("Total Spent","wpdm-premium-packages");?></th>
                        <th style="width: 200px"><?php _e("Action","wpdm-premium-packages");?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    foreach ($all_customers as $customer){
                        $uid = (int)$customer->uid;
                        $_customer = get_user_by('id', $uid);
                        ?>
                        <tr id="cr-<?php echo esc_attr($uid); ?>">
                            <td><strong><?php echo is_object($_customer) ? esc_html($_customer->display_name) : esc_html__( 'User Deleted / Not Found', 'wpdm-premium-packages' ); ?></strong></td>
                            <td><?php echo is_object($_customer) ? esc_html($_customer->user_email) : '&mdash;'; ?></td>
                            <td><?php echo is_object($_customer) ? esc_html(wp_date(get_option('date_format')." ".get_option('time_format'), strtotime($_customer->user_registered))): '&mdash;'; ?></td>
                            <td><?php echo esc_html(wpdmpp_price_format(\WPDMPP\Customer\CustomerService::getInstance()->getTotalSpent($uid))); ?></td>
                            <td>
                                <?php if(is_object($_customer)){ ?>
                                <a href="user-edit.php?user_id=<?php echo (int)$_customer->ID; ?>" class="btn btn-sm btn-info"><?php echo \WPDMPP\UI\Icons::get('pencil', 12); ?> <?php esc_html_e('Edit','wpdm-premium-packages'); ?></a>
                                <?php } ?>
                                <a href="edit.php?post_type=wpdmpro&page=customers&view=profile&id=<?php echo esc_attr($uid); ?>" class="btn btn-sm btn-primary"><?php echo \WPDMPP\UI\Icons::get('user-circle', 12); ?> <?php esc_html_e('Profile','wpdm-premium-packages'); ?></a>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center">
                <?php
                echo wpdm_paginate_links($total_customers, $limit, $page, 'paged');
                ?>
            </div>
        </div>
    </div>
</div>
