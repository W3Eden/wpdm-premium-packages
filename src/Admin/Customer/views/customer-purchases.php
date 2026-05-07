<?php
if(!defined("ABSPATH")) die("Shit happens!");
global $wpdb;
$uid = wpdm_query_var('id', 'int');
$customer = get_user_by('id', $uid);

$orderService   = \WPDMPP\Order\OrderService::instance();
$orders         = $orderService->getRawUserOrders($uid, true);

$purchased_items = $orderService->getPurchasedItems(wpdm_query_var('id', 'int'));

?>

<div class="tab-pane active">
    <div class="row">
        <div class="col-md-3">
            <div class="panel panel-default card-plain">
                <div class="panel-heading"><?=esc_attr__( 'Total Spent', 'download-manager' );?></div>
                <div class="panel-body"><h3 style="color: var(--color-success-active);margin: 0;font-size: 16pt"><?= wpdmpp_price_format(\WPDMPP\Customer\CustomerService::getInstance()->getTotalSpent($uid)); ?></h3></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-default card-plain">
                <div class="panel-heading"><?=esc_attr__( 'Total Orders', 'download-manager' );?></div>
                <div class="panel-body"><h3 style="color: var(--color-primary);margin: 0;font-size: 16pt"><?= count($orders); ?></h3></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-default card-plain">
                <div class="panel-heading"><?=esc_attr__( 'Last Login', 'download-manager' );?></div>
                <div class="panel-body"><h3 style="margin: 0;font-size: 16pt"><?= wp_date(get_option('date_format')." ".get_option('time_format'), get_user_meta($uid, '__wpdm_last_login_time', true)); ?></h3></div>
            </div>
        </div>
    </div>
    <div class="panel panel-default card-plain">
        <div class="panel-heading"><?=esc_attr__( 'Invoices', 'download-manager' );?></div>
        <table class="table table-striped">
            <thead>
            <tr>
                <th><?=esc_attr__( 'Order ID', 'download-manager' );?></th>
                <th><?=esc_attr__( 'Date', 'download-manager' );?></th>
                <th><?=esc_attr__( 'Type', 'download-manager' );?></th>
                <th><?=esc_attr__( 'Amount', 'download-manager' );?></th>
            </tr>
            </thead>
            <tbody>
            <?php
            foreach ($orders as $order) {
                $renews = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ahm_order_renews WHERE order_id = %s", $order->order_id));
                ?>
                <tr>
                    <td><?php echo \WPDMPP\UI\Icons::get('shopping-bag', 16, 'text-primary'); ?> &nbsp;<a target="_blank" href="edit.php?post_type=wpdmpro&page=orders&task=vieworder&id=<?php echo esc_attr($order->order_id); ?>"><?php echo esc_html($order->order_id); ?></a></td>
                    <td><?php echo esc_html(wp_date(get_option('date_format'), $order->date)); ?></td>
                    <td><?php esc_html_e( 'Purchase', 'download-manager' ); ?></td>
                    <td><?php echo esc_html(wpdm_valueof(maybe_unserialize($order->currency), 'sign') . wpdmpp_price_format($order->total, false)); ?></td>
                </tr>
                <?php
                foreach ($renews as $renew) {
                    ?>
                    <tr>
                        <td><?php echo \WPDMPP\UI\Icons::get('redo', 16, 'text-success'); ?> &nbsp;<?php echo esc_html($renew->order_id); ?></td>
                        <td><?php echo esc_html(wp_date(get_option('date_format'), $renew->date)); ?></td>
                        <td><?php esc_html_e( 'Renew', 'download-manager' ); ?></td>
                        <td><?php echo esc_html((is_array(maybe_unserialize($order->currency)) ? maybe_unserialize($order->currency)['sign'] : $order->currency ) . wpdmpp_price_format($order->total, false)); ?></td>
                    </tr>

                    <?php
                }
            }
            ?>
            </tbody>
        </table>
    </div>
    <div class="panel panel-default card-plain">
        <div class="panel-heading"><?=esc_attr__( 'Purchased Items', 'download-manager' );?></div>
        <table class="table table-striped">
            <thead>
            <tr>
                <th><?=esc_attr__( 'Name', 'download-manager' );?></th>
                <th><?=esc_attr__( 'Price', 'download-manager' );?></th>
                <th style="width: 100px"><?=esc_attr__( 'Actions', 'download-manager' );?></th>
            </tr>
            </thead>
            <tbody>
            <?php
            // OrderService::getPurchasedItems() returns OrderItem::toArray() arrays:
            // keys are order_id / product_id / product_name / price (not oid / pid).
            foreach ($purchased_items as $item) {
                $order_id   = wpdm_valueof($item, 'order_id');
                $product_id = (int) wpdm_valueof($item, 'product_id');
                $price      = wpdm_valueof($item, 'price', ['default' => 0]);
                ?>
                <tr>
                    <td>
                        <a target="_blank" href="edit.php?post_type=wpdmpro&page=orders&task=vieworder&id=<?php echo esc_attr($order_id); ?>"><?php echo esc_html(wpdm_valueof($item, 'product_name')); ?></a>
                    </td>
                    <td><?php echo esc_html(wpdm_valueof(maybe_unserialize($order->currency), 'sign', ['default' => '$']) . wpdmpp_price_format($price, false)); ?></td>
                    <td>
                        <a href="<?php echo esc_url(get_permalink($product_id)); ?>" target="_blank"><?php esc_html_e( 'View', 'download-manager' ); ?></a> |
                        <a href="post.php?action=edit&post=<?php echo $product_id; ?>" target="_blank"><?php esc_html_e( 'Edit', 'download-manager' ); ?></a>
                    </td>
                </tr>
                <?php
            }
            ?>
            </tbody>
        </table>
    </div>
</div>
