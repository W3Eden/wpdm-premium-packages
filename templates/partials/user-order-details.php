<?php
/**
 * Order details in Frontend User Dashboard >> Purchases >> Order details page
 *
 * This template can be overridden by copying it to yourtheme/download-manager/user-dashboard/order-details.php.
 *
 * @version     3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdmpp_settings, $wpdb;
$current_user   = wp_get_current_user();
$currency_data  = $order->getCurrency();
$currency_sign  = is_array($currency_data) && isset($currency_data['sign']) ? $currency_data['sign'] : wpdmpp_currency_sign();
$download_button_label = esc_attr__( 'Download', 'download-manager' );

// Pre-compute status data
$order_status   = $order->getOrderStatus();
$order_id       = $order->getOrderId();
$is_completed   = ($order_status === 'Completed');
$is_expired     = ($order_status === 'Expired');
$is_processing  = ($order_status === 'Processing');
$status_key     = strtolower($order_status);

// Dark mode
$color_scheme = get_option('__wpdm_color_scheme', 'system');
$dark_class   = $color_scheme === 'dark' ? ' wpdmpp-dark' : '';

// Order validity
$wpdmpp_settings['order_validity_period'] = (int)($wpdmpp_settings['order_validity_period'] ?? 0) > 0 ? (int)$wpdmpp_settings['order_validity_period'] : 365;
$usermeta = maybe_unserialize(get_user_meta($current_user->ID, 'user_billing_shipping', true));
if(is_array($usermeta)) extract($usermeta);
?>

<div class="wpdmpp-order-detail<?php echo $dark_class; ?>" id="wpdmpp-od-root"<?php if ($color_scheme === 'system') echo ' data-cs="system"'; ?>>

<?php if ($color_scheme === 'system') : ?>
<script>if(window.matchMedia('(prefers-color-scheme:dark)').matches)document.getElementById('wpdmpp-od-root').classList.add('wpdmpp-dark');</script>
<?php endif; ?>

<?php // ── Session Messages ── ?>
<?php if(\WPDM\__\Session::get('wpdm_global_msg_success')): ?>
    <div class="wpdmpp-od__alert wpdmpp-od__alert--success">
        <?php echo \WPDMPP\UI\Icons::get('check-circle', 16); ?>
        <?php echo esc_html(\WPDM\__\Session::get('wpdm_global_msg_success')); ?>
    </div>
    <?php \WPDM\__\Session::clear('wpdm_global_msg_success'); ?>
<?php endif; ?>

<?php if(\WPDM\__\Session::get('wpdm_global_msg_error')): ?>
    <div class="wpdmpp-od__alert wpdmpp-od__alert--error">
        <?php echo \WPDMPP\UI\Icons::get('info-circle', 16); ?>
        <?php echo esc_html(\WPDM\__\Session::get('wpdm_global_msg_error')); ?>
    </div>
    <?php \WPDM\__\Session::clear('wpdm_global_msg_error'); ?>
<?php endif; ?>

<?php do_action("wpdmpp_before_order_details", $order); ?>

<?php // ── Header ── ?>
<div class="wpdmpp-od__header">
    <div class="wpdmpp-od__breadcrumb">
        <a href="<?php echo esc_url($link); ?>"><?php echo \WPDMPP\UI\Icons::get('arrow-left', 14); ?> <?php _e("All Orders", "wpdm-premium-packages"); ?></a>
        <?php echo \WPDMPP\UI\Icons::get('chevron-right', 14); ?>
        <span class="wpdmpp-od__breadcrumb-current"><?php echo $title; ?></span>
        <span class="wpdmpp-status wpdmpp-status--<?php echo esc_attr($status_key); ?>"><?php echo esc_html($order_status); ?></span>
    </div>
    <div class="wpdmpp-od__actions">
        <button id="od-fullwidth-view" class="wpdmpp-btn wpdmpp-btn--sm" title="<?php esc_attr_e('Toggle Full-Width', 'wpdm-premium-packages'); ?>"><?php echo \WPDMPP\UI\Icons::get('expand', 14); ?></button>
        <?php if ( $is_completed ) : ?>
            <button type="button" class="wpdmpp-btn wpdmpp-btn--sm" onclick="WPDM.popupWindow('<?php echo esc_js(home_url("/?id={$order_id}&wpdminvoice=1")); ?>', 'Invoice', 800, 810)">
                <?php echo \WPDMPP\UI\Icons::get('file-text', 14); ?> <?php _e('Invoice', 'wpdm-premium-packages'); ?>
            </button>
        <?php endif; ?>
        <?php echo $extbtns; ?>
    </div>
</div>

<?php // ── Summary Cards ── ?>
<div class="wpdmpp-od__summary">
    <div class="wpdmpp-od__card">
        <div class="wpdmpp-od__card-label"><?php _e('Status', 'wpdm-premium-packages'); ?></div>
        <div class="wpdmpp-od__card-value">
            <span class="wpdmpp-status wpdmpp-status--<?php echo esc_attr($status_key); ?>"><?php echo esc_html($order_status); ?></span>
        </div>
    </div>
    <div class="wpdmpp-od__card">
        <div class="wpdmpp-od__card-label"><?php _e('Order Date', 'wpdm-premium-packages'); ?></div>
        <div class="wpdmpp-od__card-value"><?php echo wp_date(get_option('date_format'), $order->getDate()); ?></div>
    </div>
    <div class="wpdmpp-od__card">
        <div class="wpdmpp-od__card-label"><?php _e('Payment Method', 'wpdm-premium-packages'); ?></div>
        <div class="wpdmpp-od__card-value"><?php echo esc_html(WPDMPP()->payment->getGatewayTitle($order->getPaymentMethod())); ?></div>
    </div>
    <div class="wpdmpp-od__card">
        <div class="wpdmpp-od__card-label"><?php _e('Total', 'wpdm-premium-packages'); ?></div>
        <div class="wpdmpp-od__card-value" style="font-variant-numeric:tabular-nums"><?php echo wpdmpp_price_format($order->getTotal(), $currency_sign); ?></div>
    </div>
</div>

<?php // ── Subscription Info ── ?>
<?php if(isset($wpdmpp_settings['auto_renew']) && $wpdmpp_settings['auto_renew'] == 1) :
    $auto_renew_active = (int)$order->getAutoRenew() === 1;
    $renew_count = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(ID) FROM {$wpdb->prefix}ahm_order_renews WHERE order_id = %s",
        $order_id
    ) );
?>
<div class="wpdmpp-od__subscription">
    <div class="wpdmpp-od__sub-item">
        <div class="wpdmpp-od__sub-label"><?php _e('Auto Renew', 'wpdm-premium-packages'); ?></div>
        <div class="wpdmpp-od__sub-value">
            <span id="wpdmpp-csstatus" class="wpdmpp-renew-badge <?php echo $auto_renew_active ? 'wpdmpp-renew-badge--active' : 'wpdmpp-renew-badge--inactive'; ?>">
                <?php echo \WPDMPP\UI\Icons::get($auto_renew_active ? 'sync' : 'toggle-off', 12); ?>
                <?php echo $auto_renew_active ? __('Active', 'wpdm-premium-packages') : __('Inactive', 'wpdm-premium-packages'); ?>
            </span>
        </div>
    </div>
    <div class="wpdmpp-od__sub-item">
        <div class="wpdmpp-od__sub-label"><?php echo $auto_renew_active ? __('Next Renew', 'wpdm-premium-packages') : __('Expiry', 'wpdm-premium-packages'); ?></div>
        <div class="wpdmpp-od__sub-value"><?php echo wp_date(get_option('date_format'), $order->getExpireDate()); ?></div>
    </div>
    <div class="wpdmpp-od__sub-item">
        <div class="wpdmpp-od__sub-label"><?php _e('Renew Cycle', 'wpdm-premium-packages'); ?></div>
        <div class="wpdmpp-od__sub-value"><?php echo $renew_count; ?></div>
    </div>
    <div class="wpdmpp-od__sub-item">
        <div class="wpdmpp-od__sub-label">&nbsp;</div>
        <div class="wpdmpp-od__sub-value">
            <?php if($is_completed): ?>
                <?php if($auto_renew_active): ?>
                    <button id="btn-cansub" class="wpdmpp-btn wpdmpp-btn--danger wpdmpp-btn--sm"><?php _e('Cancel Subscription', 'wpdm-premium-packages'); ?></button>
                <?php else: ?>
                    <button id="btn-actsub" class="wpdmpp-btn wpdmpp-btn--sm"><?php _e('Activate', 'wpdm-premium-packages'); ?></button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php // ── Order Items ── ?>
<div class="wpdmpp-od__section">
    <h3 class="wpdmpp-od__section-title"><?php echo \WPDMPP\UI\Icons::get('shopping-bag', 18); ?> <?php _e("Order Items", "wpdm-premium-packages"); ?></h3>
    <div class="wpdmpp-od__items-wrap">

        <?php // Grid header
        $has_discount_class = ($coupon_discount > 0 || $role_discount > 0) ? ' has-discount' : '';
        $has_download_class = $is_completed ? ' has-download' : '';
        ?>
        <div class="wpdmpp-od__items-head<?php echo $has_discount_class . $has_download_class; ?>">
            <div><?php _e("Product", "wpdm-premium-packages"); ?></div>
            <div style="text-align:center"><?php _e("Qty", "wpdm-premium-packages"); ?></div>
            <div class="wpdmpp-od__col-right"><?php _e("Price", "wpdm-premium-packages"); ?></div>
            <?php if($coupon_discount > 0 || $role_discount > 0): ?>
                <div class="wpdmpp-od__col-right"><?php _e("Discount", "wpdm-premium-packages"); ?></div>
            <?php endif; ?>
            <div class="wpdmpp-od__col-right"><?php _e("Total", "wpdm-premium-packages"); ?></div>
            <?php if($is_completed): ?>
                <div class="wpdmpp-od__col-right"><?php _e("Download", "wpdm-premium-packages"); ?></div>
            <?php endif; ?>
        </div>

        <?php
        $total = 0;
        $cart_items = $order->getCartData();

        foreach ($items as $item) :
            $ditem = null;
            if(wpdm_valueof($item, 'product_type') !== 'dynamic')
                $ditem = get_post($item['pid']);

            $discount_r     = $item['role_discount'];
            $prices         = 0;
            $variations     = "";
            $discount       = $discount_r;

            $itotal         = number_format(((($item['price'] + $prices) * $item['quantity']) - $discount - $item['coupon_discount']), 2, ".", "");
            $total          += $itotal;
            $download_link  = \WPDMPP\WPDMPremiumPackage::customerDownloadURL($item['pid'], $order_id);
            $licenseurl     = home_url("/?task=getlicensekey&file={$item['pid']}&oid={$order_id}");

            $license = maybe_unserialize($item['license']);
            $license_label = isset($license['info'], $license['info']['name'])
                ? '<span class="ttip color-purple" title="'.esc_html($license['info']['description']).'">'.sprintf(__("%s License","wpdm-premium-packages"), $license['info']['name']).'</span>'
                : '';

            // License key button
            $licenseg = "&mdash;";
            if (get_post_meta($item['pid'], '__wpdm_enable_license_key', true) == 1 && $is_completed) {
                $key_icon = \WPDMPP\UI\Icons::get('key', 14);
                $licenseg = '<a id="lic_'.$item['pid'].'_'.$order_id.'_btn" onclick="return getkey(\''.$item['pid'].'\',\''.$order_id.'\', \'#\'+this.id);" class="wpdmpp-btn wpdmpp-btn--xs wpdmpp-btn--primary" data-placement="top" data-toggle="popover" href="#">'.$key_icon.'</a>';
            }

            // Files
            $files = WPDM()->package->getFiles($item['pid'], true);
            $cart  = $order->getCartData();

            $sfiles = isset($cart[$item['pid']], $cart[$item['pid']]['files']) ? $cart[$item['pid']]['files'] : array();
            $sfiles = is_array($sfiles) ? $sfiles : array();
            $cfiles = array();
            foreach ($sfiles as $fID){
                if($fID !== '' && isset($files[$fID]))
                    $cfiles[$fID] = $files[$fID];
            }

            // Get files for purchased license
            if(count($cfiles) === 0) {
                $all_licenses = wpdmpp_get_licenses();
                $starter = array_keys($all_licenses)[0];
                $_license = wpdm_valueof($cart, "{$item['pid']}/license/id");
                if(!$_license) $_license = $starter;
                $license_pack = $ditem ? get_post_meta($item['pid'], "__wpdm_license_pack", true) : '';
                $license_pack = wpdm_valueof($license_pack, $_license);
                if(is_array($license_pack)) {
                    foreach ($license_pack as $fID) {
                        if(isset($files[$fID]))
                            $cfiles[$fID] = $files[$fID];
                    }
                }
            }

            if(is_array($cfiles) && count($cfiles) > 0)
                $files = $cfiles;

            if(!is_array($files)) $files = [];

            $file_count = count($files);
            $discount = number_format(floatval($discount), 2);
            $item['price'] = number_format($item['price'], 2);

            $show_download_button = $is_completed && (
                ($file_count > 1 && !(int)get_wpdmpp_option('disable_multi_file_download', 0))
                || $file_count === 1
            );
        ?>

        <div class="wpdmpp-od__item<?php echo $has_discount_class . $has_download_class; ?>">
            <div class="wpdmpp-od__item-product">
                <div class="wpdmpp-od__item-thumb"><?php WPDMPP()->cart->itemThumb($item, true, ['style' => 'width: 40px']) ?></div>
                <div class="wpdmpp-od__item-info">
                    <div class="wpdmpp-od__item-name"><?php WPDMPP()->cart->itemLink($item) ?></div>
                    <div class="wpdmpp-od__item-meta">
                        <?php WPDMPP()->cart->itemInfo($item); ?>
                        <?php if($license_label): ?> <?php echo $license_label; ?><?php endif; ?>
                    </div>
                    <div class="wpdmpp-od__item-license" id="lic_<?php echo $item['pid'].'_'.$order_id; ?>"><?php echo $licenseg; ?></div>
                </div>
            </div>

            <div class="wpdmpp-od__item-qty"><?php echo $item['quantity']; ?></div>
            <div class="wpdmpp-od__item-price"><?php echo wpdmpp_price_format($item['price'], $currency_sign, true); ?></div>

            <?php if($coupon_discount > 0 || $role_discount > 0): ?>
                <div class="wpdmpp-od__item-price">
                    <?php
                    $item_discount = floatval($item['coupon_discount']) + floatval($discount);
                    if($item_discount > 0) {
                        echo '&minus; ' . wpdmpp_price_format(number_format($item_discount, 2), $currency_sign, true);
                    } else {
                        echo '&mdash;';
                    }
                    ?>
                </div>
            <?php endif; ?>

            <div class="wpdmpp-od__item-total"><?php echo WPDMPP()->order->itemCost($item, $currency_sign); ?></div>

            <?php if ($is_completed) : ?>
            <div class="wpdmpp-od__item-download">
                <?php if ($show_download_button): ?>
                    <a href="<?php echo esc_url($download_link); ?>" class="wpdmpp-btn wpdmpp-btn--success wpdmpp-btn--xs"><?php echo \WPDMPP\UI\Icons::get('download', 12); ?> <?php echo esc_html($download_button_label); ?></a>
                <?php endif; ?>
                <?php if ($file_count > 1): ?>
                    <button type="button" class="wpdmpp-btn wpdmpp-btn--toggle wpdmpp-od__toggle-files" data-target="#wpdmpp-files-<?php echo esc_attr($item['pid']); ?>">
                        <?php printf(__('Files (%d)', 'wpdm-premium-packages'), $file_count); ?>
                        <?php echo \WPDMPP\UI\Icons::get('chevron-down', 12); ?>
                    </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php // Expandable file panel ?>
        <?php if ($is_completed && $file_count > 1) : ?>
        <div class="wpdmpp-od__files" id="wpdmpp-files-<?php echo esc_attr($item['pid']); ?>">
            <?php if ($file_count > 5): ?>
                <input type="search" class="wpdmpp-od__files-search wpdm-od-search-file" data-filelist="#wpdmpp-filelist-<?php echo esc_attr($item['pid']); ?>" placeholder="<?php echo esc_attr(sprintf(__("Search files... (%d total)", "download-manager"), $file_count)); ?>" />
            <?php endif; ?>
            <ul class="wpdmpp-od__files-list" id="wpdmpp-filelist-<?php echo esc_attr($item['pid']); ?>">
                <?php foreach ($files as $ind => $ff):
                    $data = $ditem ? get_post_meta($ditem->ID,'__wpdm_fileinfo', true) : [];
                    $file_title = isset($data[$ind], $data[$ind]['title']) && !empty($data[$ind]['title']) ? $data[$ind]['title'] : basename($ff);
                ?>
                <li class="wpdmpp-od__file-item">
                    <span class="wpdmpp-od__file-name"><?php echo esc_html($file_title); ?></span>
                    <a href="<?php echo esc_url($download_link . '&ind=' . $ind); ?>" class="wpdmpp-btn wpdmpp-btn--success wpdmpp-btn--xs"><?php _e("Download", "download-manager"); ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php
        // Order item filter hook
        $order_item = apply_filters("wpdmpp_order_item", "", $item);
        if ($order_item != '') : ?>
            <div class="wpdmpp-od__item-extra"><?php echo $order_item; ?></div>
        <?php endif;

        endforeach; ?>
    </div>
</div>

<?php // ── Financial Totals ── ?>
<div class="wpdmpp-od__totals">
    <div class="wpdmpp-od__totals-inner">
        <div class="wpdmpp-od__total-row">
            <span><?php _e("Subtotal", "wpdm-premium-packages"); ?></span>
            <span><?php echo wpdmpp_price_format($order->getSubtotal(), $currency_sign); ?></span>
        </div>
        <div class="wpdmpp-od__total-row">
            <span><?php _e("Coupon Discount", "wpdm-premium-packages"); ?></span>
            <span>&minus; <?php echo wpdmpp_price_format($order->getCouponDiscount(), $currency_sign); ?></span>
        </div>
        <div class="wpdmpp-od__total-row">
            <span><?php _e("Tax", "wpdm-premium-packages"); ?></span>
            <span>+ <?php echo wpdmpp_price_format($order->getTax(), $currency_sign); ?></span>
        </div>
        <hr class="wpdmpp-od__total-divider">
        <div class="wpdmpp-od__total-row wpdmpp-od__total-row--grand">
            <span><?php _e("Total", "wpdm-premium-packages"); ?></span>
            <span><?php echo wpdmpp_price_format($order->getTotal(), $currency_sign); ?></span>
        </div>
    </div>
</div>

<?php // ── Payment CTA ── ?>
<?php if (!$is_completed) :
    $purl = home_url('/?pay_now=' . $order_id);
    $homeurl = home_url('/');

    if ($is_expired) :
        $vdlink = sprintf(__("Get continuous support and update for another %d days", "wpdm-premium-packages"), $wpdmpp_settings['order_validity_period']);
        $pnow = __("Renew Now", "wpdm-premium-packages");
        $order_specific_manual_renewal = (int)\WPDMPP\Order\OrderService::instance()->getMeta($order_id, 'manual_renew');
        $disable_manual_renewal_period = ((int)get_wpdmpp_option('disable_manual_renewal_period', 90))*86400;
        $disable_manual_renewal_time = $order->getExpireDate() + $disable_manual_renewal_period;
        $manual_renewal_allowed = $disable_manual_renewal_time < time() && (int)get_wpdmpp_option('disable_manual_renew');

        if (!$manual_renewal_allowed || $order_specific_manual_renewal === 1) : ?>
            <div class="wpdmpp-od__cta" id="proceed_<?php echo $order_id; ?>">
                <div class="wpdmpp-od__cta-text"><?php echo $vdlink; ?></div>
                <a class="wpdmpp-btn wpdmpp-btn--success" onclick="return proceed2payment_<?php echo $order_id; ?>(this)" href="#"><?php echo $pnow; ?></a>
            </div>
        <?php else: ?>
            <div class="wpdmpp-od__cta" id="proceed_<?php echo $order_id; ?>">
                <div class="wpdmpp-od__cta-text"><?php _e('Manual renewal for your order is not possible. Please create new order.', 'wpdm-premium-packages'); ?></div>
                <a class="wpdmpp-btn wpdmpp-btn--success" href="<?php echo esc_url(wpdmpp_cart_url(['clone_order' => $order_id])); ?>"><?php _e('Create New Order', 'wpdm-premium-packages'); ?></a>
            </div>
        <?php endif;
    else : ?>
        <div class="wpdmpp-od__cta" id="proceed_<?php echo $order_id; ?>">
            <div class="wpdmpp-od__cta-text"><?php _e("If you still want to complete this order ", "wpdm-premium-packages"); ?></div>
            <a class="wpdmpp-btn wpdmpp-btn--success" onclick="return proceed2payment_<?php echo $order_id; ?>(this)" href="#"><?php _e("Pay Now", "wpdm-premium-packages"); ?></a>
        </div>
    <?php endif; ?>

    <script>
    function proceed2payment_<?php echo $order_id; ?>(ob){
        jQuery('#proceed_<?php echo $order_id; ?>').html('<?php echo \WPDMPP\UI\Icons::spinner(16); ?> <?php _e("Processing...", "wpdm-premium-packages"); ?>');
        jQuery.post(wpdm_url.ajax,{action:'wpdmpp_payment_intent', order_id:'<?php echo $order_id; ?>'},function(res){
            jQuery('#proceed_<?php echo $order_id; ?>').html(res);
        });
        return false;
    }
    </script>
<?php endif; ?>

<?php do_action("wpdmpp_after_order_details", $order); ?>

<?php // ── Renewal Invoices (inlined from renew-invoices.php) ── ?>
<?php if(count($renews) > 0): ?>
<div class="wpdmpp-od__section wpdmpp-od__invoices">
    <h3 class="wpdmpp-od__section-title"><?php echo \WPDMPP\UI\Icons::get('file-text', 18); ?> <?php _e('Renewal Invoices', 'wpdm-premium-packages'); ?></h3>
    <div class="wpdmpp-od__invoice-list">
        <?php foreach ($renews as $renew): ?>
        <div class="wpdmpp-od__invoice-row">
            <span><?php echo wp_date(get_option('date_format'), $renew->date); ?></span>
            <button type="button" class="wpdmpp-btn wpdmpp-btn--sm" onclick="WPDM.popupWindow('<?php echo esc_js(home_url("/?id={$order_id}&wpdminvoice=1&renew={$renew->date}")); ?>','Invoice','800','810'); return false;">
                <?php echo \WPDMPP\UI\Icons::get('file-text', 14); ?> <?php _e('View Invoice', 'wpdm-premium-packages'); ?>
            </button>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php // ── Order Notes (inlined from order-notes.php) ── ?>
<?php if((int)get_wpdmpp_option('disable_order_notes', 0) === 0): ?>
<div class="wpdmpp-od__section wpdmpp-od__notes">
    <h3 class="wpdmpp-od__section-title"><?php echo \WPDMPP\UI\Icons::get('edit', 18); ?> <?php _e('Order Notes', 'wpdm-premium-packages'); ?></h3>

    <div id="all-notes">
    <?php
    $order_notes = $order->getNotes();
    if (isset($order_notes['messages'])) :
        foreach ($order_notes['messages'] as $time => $order_note) :
            $copy = array();
            if (isset($order_note['admin'])) $copy[] = 'Admin';
            if (isset($order_note['seller'])) $copy[] = 'Seller';
            if (isset($order_note['customer'])) $copy[] = 'Customer';
    ?>
    <div class="wpdmpp-od__note">
        <div class="wpdmpp-od__note-body">
            <?php echo strip_tags(wpautop(stripslashes_deep($order_note['note'])), "<a><strong><b><img><br><p>"); ?>
        </div>
        <?php if (isset($order_note['file']) && is_array($order_note['file'])) : ?>
        <div class="wpdmpp-od__note-attachments">
            <?php foreach ($order_note['file'] as $id => $file) :
                $aid = \WPDM\__\Crypt::Encrypt($order_id . "|||" . $time . "|||" . $file);
            ?>
                <a href="<?php echo esc_url(home_url("/?oid=" . $order_id . "&_atcdl=" . $aid)); ?>">
                    <?php echo \WPDMPP\UI\Icons::get('paperclip', 13); ?> <?php echo esc_html($file); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="wpdmpp-od__note-footer">
            <div class="wpdmpp-od__note-meta">
                <span class="wpdmpp-od__note-meta-item"><?php echo \WPDMPP\UI\Icons::get('pencil', 12); ?> <?php echo esc_html($order_note['by']); ?></span>
                <span class="wpdmpp-od__note-meta-item"><?php echo \WPDMPP\UI\Icons::get('clock', 12); ?> <?php echo wp_date(get_option('date_format') . " h:i", $time); ?></span>
            </div>
            <?php if (!empty($copy)): ?>
            <div class="wpdmpp-od__note-copy">
                <span><?php _e('Sent to:', 'wpdm-premium-packages'); ?></span>
                <?php echo esc_html(implode(', ', $copy)); ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach;
    endif; ?>
    </div>

    <form method="post" id="post-order-note">
        <?php wp_nonce_field(WPDM_PUB_NONCE, 'wpdmppasyncrequest'); ?>
        <input type="hidden" name="action" value="wpdmpp_add_order_note"/>
        <input type="hidden" name="order_id" value="<?php echo esc_attr($order_id); ?>"/>

        <div class="wpdmpp-od__note-form">
            <textarea required id="order-note" name="note" placeholder="<?php esc_attr_e('Write a note...', 'wpdm-premium-packages'); ?>"></textarea>

            <div class="wpdmpp-od__note-upload" id="wpdm-upload-ui">
                <div id="wpdm-drag-drop-area">
                    <button id="wpdm-browse-button" type="button" class="wpdmpp-btn wpdmpp-btn--sm">
                        <?php echo \WPDMPP\UI\Icons::get('file-upload', 14); ?> <?php _e("Select File", "download-manager"); ?>
                    </button>
                    <div class="progress" id="wmprogressbar">
                        <div id="wmprogress" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width:0%;line-height:20px;background-color:var(--o-primary,#6366f1)"></div>
                        <div style="font-size:8px;position:absolute;line-height:20px;height:20px;width:100%;z-index:999;text-align:center;color:#ffffff;letter-spacing:1px">
                            <?php _e('UPLOADING...', 'download-manager'); ?> <span id="wmloaded">0</span>%
                        </div>
                    </div>
                </div>
                <div id="filelist" style="display:flex;gap:6px;flex-wrap:wrap"></div>
            </div>

            <div class="wpdmpp-od__note-footer-bar">
                <div class="wpdmpp-od__note-recipients">
                    <span><?php _e('Send to:', 'wpdm-premium-packages'); ?></span>
                    <label><input type="checkbox" name="admin" value="1"> <?php _e('Admin', 'wpdm-premium-packages'); ?></label>
                    <label><input type="checkbox" name="seller" value="1"> <?php _e('Seller', 'wpdm-premium-packages'); ?></label>
                    <label><input type="checkbox" name="customer" value="1"> <?php _e('Customer', 'wpdm-premium-packages'); ?></label>
                </div>
                <button class="wpdmpp-btn wpdmpp-btn--primary wpdmpp-btn--sm" id="add-note-button" type="submit">
                    <?php echo \WPDMPP\UI\Icons::get('plus-circle', 14); ?> <?php _e('Add Note', 'wpdm-premium-packages'); ?>
                </button>
            </div>
        </div>
    </form>

    <?php
    // Plupload configuration
    $plupload_init = array(
        'runtimes' => 'html5,silverlight,flash,html4',
        'browse_button' => 'wpdm-browse-button',
        'container' => 'wpdm-upload-ui',
        'drop_element' => 'wpdm-drag-drop-area',
        'file_data_name' => 'attach_file',
        'multiple_queues' => false,
        'url' => admin_url('admin-ajax.php'),
        'flash_swf_url' => includes_url('js/plupload/plupload.flash.swf'),
        'silverlight_xap_url' => includes_url('js/plupload/plupload.silverlight.xap'),
        'filters' => array(array('title' => __('Allowed Files'), 'extensions' => get_option('__wpdm_allowed_file_types', 'png,pdf,jpg,txt'))),
        'multipart' => true,
        'urlstream_upload' => true,
        'multipart_params' => array(
            '_ajax_nonce' => wp_create_nonce(NONCE_KEY),
            'action' => 'wpdm_frontend_file_upload',
            'section' => 'wpdm_order_note',
        ),
    );
    $plupload_init['max_file_size'] = wp_max_upload_size() . 'b';
    $plupload_init = apply_filters('plupload_init', $plupload_init);
    ?>
</div>
<?php endif; ?>

</div><?php // .wpdmpp-order-detail ?>

<script>
jQuery(function($){

    // Fullwidth toggle
    var fullwidth = 0;
    $('body').on('click','#od-fullwidth-view', function(){
        fullwidth = fullwidth === 0 ? 1 : 0;
        $('#wpdm-dashboard-sidebar').toggle();
        $('#wpdm-dashboard-contents').toggleClass('col-md-9 col-md-12');
    });

    // File panel toggle
    $('body').on('click', '.wpdmpp-od__toggle-files', function(){
        var target = $(this).data('target');
        $(target).toggleClass('is-open');
    });

    // File search
    $('body').on('keyup', '.wpdm-od-search-file', function(){
        var value = $(this).val().toLowerCase();
        var list = $(this).data('filelist');
        $(list + ' li').each(function(){
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    <?php if(isset($wpdmpp_settings['auto_renew']) && $wpdmpp_settings['auto_renew'] == 1): ?>
    // Subscription cancel
    $('#btn-cansub').on('click', async function(){
        var confirmed = await WPDM.dialog.confirmDelete(
            '<?php echo esc_js(__('Cancel Subscription', 'wpdm-premium-packages')); ?>',
            '<?php echo esc_js(sprintf(__('If you cancel auto-renew, you will lose access to support and updates after %s. Are you sure?', 'wpdm-premium-packages'), wp_date(get_option('date_format'), $order->getExpireDate()))); ?>'
        );
        if(!confirmed) return;

        var $btn = $(this);
        $btn.attr('disabled','disabled').html('<?php echo \WPDMPP\UI\Icons::spinner(14); ?>');
        $.post(wpdm_url.ajax, {action: 'wpdmpp_cancel_subscription', __cansub: '<?php echo wp_create_nonce(NONCE_KEY) ?>', orderid: '<?php echo $order_id ?>'}, function(res){
            $btn.html('<?php echo esc_js(__('Canceled', 'wpdm-premium-packages')); ?>');
            $('#wpdmpp-csstatus').removeClass('wpdmpp-renew-badge--active').addClass('wpdmpp-renew-badge--inactive').html('<?php echo \WPDMPP\UI\Icons::get('toggle-off', 12); ?> <?php echo esc_js(__('Inactive', 'wpdm-premium-packages')); ?>');
        });
    });

    // Subscription activate info
    $('#btn-actsub').on('click', function(){
        WPDM.dialog.success(
            '<?php echo esc_js(__('Reactivate Subscription', 'wpdm-premium-packages')); ?>',
            '<?php echo esc_js(__('Please send an order note to reactivate your subscription.', 'wpdm-premium-packages')); ?>'
        );
    });
    <?php endif; ?>

    <?php if((int)get_wpdmpp_option('disable_order_notes', 0) === 0): ?>
    // Add note AJAX
    $('#post-order-note').submit(function(){
        $('#add-note-button').html('<?php echo \WPDMPP\UI\Icons::spinner(14); ?> <?php echo esc_js(__('Adding...', 'wpdm-premium-packages')); ?>');
        $(this).ajaxSubmit({
            url: '<?php echo admin_url('/admin-ajax.php'); ?>',
            success: function(res){
                $('#add-note-button').html('<?php echo \WPDMPP\UI\Icons::get('plus-circle', 14); ?> <?php echo esc_js(__('Add Note', 'wpdm-premium-packages')); ?>');
                $('#filelist').html('');
                if(res !== 'error'){
                    $('#all-notes').append(res);
                    $('#order-note').val('');
                } else {
                    WPDM.dialog.error('<?php echo esc_js(__('Error', 'wpdm-premium-packages')); ?>', '<?php echo esc_js(__('Something went wrong. Please try again.', 'wpdm-premium-packages')); ?>');
                }
            }
        });
        return false;
    });

    // Plupload init
    var uploader = new plupload.Uploader(<?php echo json_encode($plupload_init); ?>);

    uploader.bind('Init', function(up){
        var uploaddiv = $('#wpdm-upload-ui');
        if(up.features.dragdrop){
            uploaddiv.addClass('drag-drop');
            $('#wpdm-drag-drop-area')
                .bind('dragover.wp-uploader', function(){ uploaddiv.addClass('drag-over'); })
                .bind('dragleave.wp-uploader, drop.wp-uploader', function(){ uploaddiv.removeClass('drag-over'); });
        } else {
            uploaddiv.removeClass('drag-drop');
            $('#wpdm-drag-drop-area').unbind('.wp-uploader');
        }
    });

    uploader.init();

    uploader.bind('Error', function(uploader, error){
        WPDM.dialog.error('<?php echo esc_js(__('Upload Error', 'wpdm-premium-packages')); ?>', error.message);
        $('#wmprogressbar').hide();
        $('#wpdm-browse-button').show();
    });

    uploader.bind('FilesAdded', function(up, files){
        $('#wpdm-browse-button').hide();
        $('#wmprogressbar').show();
        plupload.each(files, function(file){
            $('#wmprogress').css('width', file.percent + '%');
            $('#wmloaded').html(file.percent);
            jQuery('#filelist').append('<div class="file" id="' + file.id + '"><b>' + file.name + '</b> (<span>' + plupload.formatSize(0) + '</span>/' + plupload.formatSize(file.size) + ')</div>');
        });
        up.refresh();
        up.start();
    });

    uploader.bind('UploadProgress', function(up, file){
        $('#wmprogress').css('width', file.percent + '%');
        $('#wmloaded').html(file.percent);
        jQuery('#' + file.id + ' span').html(plupload.formatSize(parseInt(file.size * file.percent / 100)));
    });

    uploader.bind('FileUploaded', function(up, file, data){
        data = data.response.split('|||');
        $('#wmprogressbar').hide();
        $('#wpdm-browse-button').show();
        jQuery('#' + file.id).remove();
        var d = new Date();
        var ID = d.getTime();
        var filename = data[1];
        var fileinfo = "<span id='file_" + ID + "' class='atcf'><a href='#' rel='#file_" + ID + "' class='del-file' style='color:var(--o-danger,#ef4444)'><?php echo \WPDMPP\UI\Icons::get('close', 14); ?></a> <input type='hidden' name='file[]' value='" + filename + "' />" + filename + "</span>";
        jQuery('#filelist').prepend(fileinfo);
    });
    <?php endif; ?>

});
</script>
