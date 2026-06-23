<?php
/**
 * Order details Template for [wpdm-pp-guest-orders] shortcode
 *
 * This template can be overridden by copying it to yourtheme/download-manager/partials/guest-order-details.php.
 *
 * @version     2.0.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

global $wpdmpp_settings;
$wpdmpp_settings['order_validity_period'] = (int)$wpdmpp_settings['order_validity_period'] > 0 ? (int)$wpdmpp_settings['order_validity_period'] : 365;

if( \WPDM\__\Session::get('guest_order') ){

    $csign              =  wpdmpp_currency_sign();
    $link               = get_permalink();
    $orderService       = \WPDMPP\Order\OrderService::instance();
    $order              = $orderService->getOrder(\WPDM\__\Session::get('guest_order'));
    $currency           = $order->getCurrency();
    $csign              = is_array($currency) && isset($currency['sign']) ? $currency['sign'] : '$';
    $csign_before       = wpdmpp_currency_sign_position() == 'before' ? $csign : '';
    $csign_after        = wpdmpp_currency_sign_position() == 'after' ? $csign : '';
    $cart_data          = $order->getCartData();
    $items              = $orderService->getOrderItemsAsArrays($order->getOrderId());

    if (count($items) == 0) {
        foreach ($cart_data as $pid => $noi) {
            $newi = get_posts(array('post_type' => 'wpdmpro', 'meta_key' => '__wpdm_legacy_id', 'meta_value' => $pid));
            $new_cart_data[$newi[0]->ID] = array("quantity" => $noi, "variation" => "", "price" => get_post_meta($newi[0]->ID, "__wpdm_base_price", true));
            $new_order_items[] = $newi[0]->ID;
        }

        $orderService->updateOrder(array('cart_data' => serialize($new_cart_data), 'items' => serialize($new_order_items)), $order->getOrderId());
        $orderService->saveOrderItems($new_cart_data, $order->getOrderId());
        $items = $orderService->getOrderItemsAsArrays($order->getOrderId());
    }

    $order_title  = $order->getTitle() ?: sprintf(__('Order # %s', 'wpdm-premium-packages'), $order->getOrderId());
    $order_status = $order->getOrderStatus();

    // Status → [token, icon] mapping for the badge.
    $wpdmpp_status_map = array(
        'Completed'  => array('success', 'check-circle'),
        'Processing' => array('warning', 'clock'),
        'Pending'    => array('warning', 'clock'),
        'Expired'    => array('info', 'times-circle'),
        'Cancelled'  => array('danger', 'close'),
        'Refunded'   => array('danger', 'redo'),
    );
    $wpdmpp_status_meta = isset($wpdmpp_status_map[$order_status]) ? $wpdmpp_status_map[$order_status] : array('info', 'circle-dot');
    ?>
    <div class="wpdmpp-go__order">

        <div class="wpdmpp-go__order-head">
            <div class="wpdmpp-go__order-id">
                <h2 class="wpdmpp-go__order-title"><?php echo esc_html($order_title); ?></h2>
                <span class="wpdmpp-go__badge wpdmpp-go__badge--<?php echo esc_attr($wpdmpp_status_meta[0]); ?>">
                    <?php echo \WPDMPP\UI\Icons::get($wpdmpp_status_meta[1], 14); ?>
                    <?php echo esc_html($order_status); ?>
                </span>
            </div>

            <div class="wpdmpp-go__order-actions">
                <?php if ($order_status == 'Completed') { ?>
                    <button class="wpdmpp-go__btn wpdmpp-go__btn--ghost" id="edit-billing" data-toggle="modal" data-target="#billing-modal">
                        <?php echo \WPDMPP\UI\Icons::get('pencil', 16); ?> <span><?php _e("Edit Billing", "wpdm-premium-packages"); ?></span>
                    </button>
                    <a class="wpdmpp-go__btn wpdmpp-go__btn--ghost" href="#"
                       onclick="window.open('?id=<?php echo esc_attr($order->getOrderId()); ?>&amp;wpdminvoice=1','<?php esc_attr_e("Invoice", "wpdm-premium-packages"); ?>','height=720, width=800, toolbar=0'); return false;">
                        <?php echo \WPDMPP\UI\Icons::get('file-text', 16); ?> <span><?php _e('Invoice', 'wpdm-premium-packages'); ?></span>
                    </a>
                <?php } ?>
                <a class="wpdmpp-go__btn wpdmpp-go__btn--ghost wpdmpp-go__btn--exit" href="<?php echo esc_url(home_url('/?exitgo=1')); ?>">
                    <?php echo \WPDMPP\UI\Icons::get('arrow-left', 16); ?> <span><?php _e('Exit', 'wpdm-premium-packages'); ?></span>
                </a>
            </div>
        </div>

        <div class="wpdmpp-go__table-wrap">
            <table class="wpdmpp-go__table">
                <thead>
                <tr>
                    <th><?php _e("Product", "wpdm-premium-packages"); ?></th>
                    <th class="wpdmpp-go__num"><?php _e("Qty", "wpdm-premium-packages"); ?></th>
                    <th class="wpdmpp-go__num"><?php _e("Unit Price", "wpdm-premium-packages"); ?></th>
                    <th class="wpdmpp-go__num"><?php _e("Coupon", "wpdm-premium-packages"); ?></th>
                    <th class="wpdmpp-go__num"><?php _e("Total", "wpdm-premium-packages"); ?></th>
                    <th class="wpdmpp-go__num"><?php _e("Download", "wpdm-premium-packages"); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php

                $total = 0;

                foreach ($items as $item) {
                    $ditem          = get_post($item['pid']);

                    if ( ! is_object( $ditem ) ) {
                        $ditem              = new stdClass();
                        $ditem->ID          = 0;
                        $ditem->post_title  = "[Item Deleted]";
                    }

                    $meta           = get_post_meta($ditem->ID, 'wpdmpp_list_opts', true);
                    $price          = $item['price'] * $item['quantity'];
                    $discount_r     = $item['role_discount'];
                    $prices         = 0;
                    $variations     = "";
                    $discount       = $discount_r;
                    $_variations    = isset($item['variations']) ? maybe_unserialize($item['variations']) : [];

                    if(is_array($_variations)) {
	                    foreach ( $_variations as $vr ) {
		                    $variations .= "{$vr['name']}: +{$csign_before}" . number_format( floatval( $vr['price'] ), 2 ) . $csign_after;
		                    $prices     += number_format( floatval( $vr['price'] ), 2, ".", "" );
	                    }
                    }

                    $itotal         = number_format(((($item['price'] + $prices) * $item['quantity']) - $discount - $item['coupon_discount']), 2, ".", "");
                    $total         += $itotal;
                    $download_link  = \WPDMPP\WPDMPremiumPackage::customerDownloadURL( $item['pid'], $order->getOrderId() );
                    $licenseurl     = home_url("/?task=getlicensekey&file={$item['pid']}&oid={$order->getOrderId()}");
                    $order_item     = "";

                    $product_cell   = "<span class='wpdmpp-go__product-name'>" . esc_html($ditem->post_title) . "</span>";
                    if ($variations !== "") {
                        $product_cell .= "<span class='wpdmpp-go__product-meta'>{$variations}</span>";
                    }

                    if ($order_status == 'Completed') {
                        if (get_post_meta($item['pid'], '__wpdm_enable_license_key', true) ===  1) {
                            $key_icon = \WPDMPP\UI\Icons::get('key', 16);
                            $licenseg = <<<LIC
<a id="lic_{$item['pid']}_{$order->getOrderId()}_btn" onclick="return getkey('{$item['pid']}','{$order->getOrderId()}', '#'+this.id);" class="wpdmpp-go__icon-btn" data-placement="top" data-toggle="popover" href="#">{$key_icon}</a>
LIC;

                        } else
                            $licenseg = "&mdash;";

                        $indf       = "";
                        $files      = maybe_unserialize(get_post_meta($ditem->ID, '__wpdm_files', true));

                        $cart       = $order->getCartData();
                        $sfiles     = $cart[$item['pid']]['files'];
                        $sfiles     = is_array($sfiles)?array_keys($sfiles):array();
                        $cfiles     = array();

                        foreach ($sfiles as $fID){
                            if(isset($files[$fID]))
                                $cfiles[$fID] = $files[$fID];
                        }

                        if(count($cfiles) > 0)
                            $files  = $cfiles;

                        if (count($files) > 1 && $order_status == 'Completed') {
                            $index  = 0;

                            foreach ($files as $ind => $ff) {
                                $data   = get_post_meta($ditem->ID, '__wpdm_fileinfo', true);
                                $title  = isset($data[$ind], $data[$ind]['title']) ? $data[$ind]['title'] : basename($ff);
                                $index  = $ind;
                                $download_icon = \WPDMPP\UI\Icons::get('download', 16);
                                $ff     = "<a class='wpdmpp-go__file-row ttip' title='".esc_attr__('Click to download', 'wpdm-premium-packages')."' href='{$download_link}&ind={$index}'><span>" . esc_html($title) . "</span> {$download_icon}</a>";
                                $indf   .= "$ff";
                            }
                        }

                        $discount       = number_format(floatval($discount), 2,".", ",");
                        $item['price']  = number_format($item['price'], 2,".", ",");
                        ?>

                        <tr class="wpdmpp-go__item">
                        <td data-label="<?php esc_attr_e('Product', 'wpdm-premium-packages'); ?>"><?php echo $product_cell; ?></td>
                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Qty', 'wpdm-premium-packages'); ?>"><?php echo (int) $item['quantity']; ?></td>
                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Unit Price', 'wpdm-premium-packages'); ?>"><?php echo wpdmpp_price_format($item['price']); ?></td>
                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Coupon', 'wpdm-premium-packages'); ?>"><?php echo wpdmpp_price_format($item['coupon_discount']); ?></td>
                        <td class="wpdmpp-go__num wpdmpp-go__strong" data-label="<?php esc_attr_e('Total', 'wpdm-premium-packages'); ?>"><?php echo wpdmpp_price_format($itotal); ?></td>

                    <?php } else {

                        $discount = number_format(floatval($discount), 2);
                        $item['price'] = number_format($item['price'], 2);

                        ?>
                        <tr class="wpdmpp-go__item">
                        <td data-label="<?php esc_attr_e('Product', 'wpdm-premium-packages'); ?>"><?php echo $product_cell; ?></td>
                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Qty', 'wpdm-premium-packages'); ?>"><?php echo (int) $item['quantity']; ?></td>
                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Unit Price', 'wpdm-premium-packages'); ?>"><?php echo wpdmpp_price_format($item['price']); ?></td>
                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Coupon', 'wpdm-premium-packages'); ?>"><?php echo wpdmpp_price_format($item['coupon_discount']); ?></td>
                        <td class="wpdmpp-go__num wpdmpp-go__strong" data-label="<?php esc_attr_e('Total', 'wpdm-premium-packages'); ?>"><?php echo wpdmpp_price_format($itotal); ?></td>
                        <?php
                    }

                    $single_items_actions = apply_filters("wpdmpp_order_item_details_frontend", "", $order, $ditem);

                    if ($order_status == 'Completed') {
	                    $show_download_button = (
		                    //When there are multiple files and multi-file download is not disabled
		                    (is_array($files) && count($files) > 1 && !(int)get_wpdmpp_option('disable_multi_file_download', 0))
		                    // Or when there is only one file
		                    || ( is_array($files) && count($files) === 1 )
	                    );

                        $spec = "";
                        if (count($files) > 1) {
                            $list_icon = \WPDMPP\UI\Icons::get('list', 16);
                            $spec = <<<SPEC
<a class="wpdmpp-go__icon-btn wpdmpp-go__icon-btn--list" href="#" data-toggle="modal" data-target="#dpop" onclick="jQuery('#dpop .modal-body').html(jQuery('#indvd-{$ditem->ID}').html());">{$list_icon}</a></div><div id="indvd-{$ditem->ID}" style="display:none;"><div class='wpdmpp-go__file-list'>{$indf}</div>
SPEC;
                        }

                        ?>

                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Download', 'wpdm-premium-packages'); ?>">
                            <div class="wpdmpp-go__item-actions">
	                            <?php if ($show_download_button){ ?>
                                <a href="<?php echo $download_link; ?>" class="wpdmpp-go__icon-btn wpdmpp-go__icon-btn--dl" title="<?php esc_attr_e('Download', 'wpdm-premium-packages'); ?>"><?php echo \WPDMPP\UI\Icons::get('download', 16); ?></a>
                                <?php } ?>
                                <?php echo $spec.$single_items_actions; ?>
                            </div>
                        </td>
                        </tr>
                    <?php } else { ?>
                        <td class="wpdmpp-go__num" data-label="<?php esc_attr_e('Download', 'wpdm-premium-packages'); ?>">&mdash;</td>
                        </tr>
                    <?php }

                    $order_item = apply_filters("wpdmpp_order_item", "", $item);

                    if ($order_item != '') { ?>
                        <tr><td colspan='6'><?php echo $order_item; ?></td></tr>
                    <?php }
                }


                $vdlink = __("If you still want to complete this order ", "wpdm-premium-packages");
                $vdlink_expired = sprintf(__("If you want to get continuous support and update for another %d days", "wpdm-premium-packages"), $wpdmpp_settings['order_validity_period']);
                $pnow = __("Pay Now", "wpdm-premium-packages");
                $pnow_expired = __("Renew Now", "wpdm-premium-packages");
                $cart_discount_formatted = number_format($order->getTotalDiscount(), 2, ".", "");
                $order_total_formatted = number_format($order->getTotal(), 2, ".", "");

                ?>
                </tbody>
            </table>
        </div>

        <div class="wpdmpp-go__summary">
            <?php if ((float) $cart_discount_formatted > 0) { ?>
            <div class="wpdmpp-go__summary-row">
                <span><?php _e("Discount", "wpdm-premium-packages"); ?></span>
                <span><?php echo wpdmpp_price_format($cart_discount_formatted); ?></span>
            </div>
            <?php } ?>
            <div class="wpdmpp-go__summary-row wpdmpp-go__summary-row--total">
                <span><?php _e("Total", "wpdm-premium-packages"); ?></span>
                <span><?php echo wpdmpp_price_format($order_total_formatted); ?></span>
            </div>
        </div>

        <div class="modal fade" tabindex="-1" role="dialog" id="dpop" data-backdrop="static">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title m-0 text-white"><?php _e('Purchased Files','wpdm-premium-packages'); ?></h5>
                    </div>
                    <div class="modal-body p-0"></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-xs btn-secondary" data-dismiss="modal">
                             <?php _e('Close', 'wpdm-premium-packages'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <?php

        if ($order_status != 'Completed') {
            if ($order_status == 'Expired') {
                $vdlink = $vdlink_expired;
                $pnow = $pnow_expired;
            }
            $purl = home_url('/?pay_now=' . $order->getOrderId());
            ?>
            <div class="wpdmpp-go__pay">
                <div class="wpdmpp-go__pay-copy">
                    <span class="wpdmpp-go__pay-text"><?php echo esc_html($vdlink); ?></span>
                </div>
                <div id="proceed_<?php echo esc_attr($order->getOrderId()); ?>" class="wpdmpp-go__pay-action">
                    <a class="wpdmpp-go__btn wpdmpp-go__btn--success" onclick="return proceed2payment_<?php echo esc_attr($order->getOrderId()); ?>(this)" href="#">
                        <?php echo \WPDMPP\UI\Icons::get('credit-card', 16); ?> <span><?php echo esc_html($pnow); ?></span>
                    </a>
                </div>
            </div>
            <script>
                function proceed2payment_<?php echo $order->getOrderId(); ?>(ob){
                    jQuery('#proceed_<?php echo $order->getOrderId(); ?>').html('<?php echo addslashes(\WPDMPP\UI\Icons::spinner(16)); ?> <?php echo esc_js(__('Processing…', 'wpdm-premium-packages')); ?>');
                    jQuery.post('<?php echo $purl; ?>',{action:'wpdmpp_payment_intent', order_id:'<?php echo $order->getOrderId(); ?>'},function(res){
                        jQuery('#proceed_<?php echo $order->getOrderId(); ?>').html(res);
                    });
                    return false;
                }
            </script>
            <?php
        }

        $homeurl = home_url('/');
        ?>
    </div>

    <?php //include wpdm_tpl_path('partials/order-notes.php', WPDMPP_TPL_DIR);

}
