<?php
/**
 * Order details Template for [wpdm-pp-guest-orders] shortcode
 *
 * This template can be overridden by copying it to yourtheme/download-manager/partials/guest-order-details.php.
 *
 * @version     3.0.0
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

    $order_id     = $order->getOrderId();
    $order_title  = $order->getTitle() ?: sprintf(__('Order # %s', 'wpdm-premium-packages'), $order_id);
    $order_status = $order->getOrderStatus();
    $is_completed = ($order_status === 'Completed');
    $is_refunded  = ($order_status === 'Refunded');
    $item_count   = count($items);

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

    // Hero total label is status-aware.
    if ($is_refunded) {
        $hero_label = __('Refunded', 'wpdm-premium-packages');
    } elseif ($is_completed) {
        $hero_label = __('You paid', 'wpdm-premium-packages');
    } else {
        $hero_label = __('Amount due', 'wpdm-premium-packages');
    }

    // Financial figures (derive a balancing subtotal for legacy orders that never stored one).
    $f_total    = (float) $order->getTotal();
    $f_discount = (float) $order->getTotalDiscount();
    $f_tax      = (float) $order->getTax();
    $f_subtotal = (float) $order->getSubtotal();
    if ($f_subtotal <= 0) {
        $f_subtotal = $f_total + $f_discount - $f_tax;
    }

    $txn        = $order->getTransactionId();
    $pay_method = $order->getPaymentMethodLabel() ?: $order->getPaymentMethod();
    $bill_name  = $order->getBillingName();
    $bill_email = $order->getBillingEmail();
    $order_date = $order->getFormattedDate();
    ?>
    <div class="wpdmpp-go__order wpdmpp-go__order--<?php echo esc_attr($wpdmpp_status_meta[0]); ?>">

        <!-- ── Header: identity + hero total ── -->
        <div class="wpdmpp-go__order-head">
            <div class="wpdmpp-go__order-id">
                <span class="wpdmpp-go__eyebrow"><?php _e('Order', 'wpdm-premium-packages'); ?></span>
                <h2 class="wpdmpp-go__order-title">
                    <span class="wpdmpp-go__order-no"><?php echo esc_html($order_title); ?></span>
                    <button type="button" class="wpdmpp-go__copy" data-copy="<?php echo esc_attr($order_id); ?>"
                            title="<?php esc_attr_e('Copy order ID', 'wpdm-premium-packages'); ?>" aria-label="<?php esc_attr_e('Copy order ID', 'wpdm-premium-packages'); ?>">
                        <span class="wpdmpp-go__copy-i"><?php echo \WPDMPP\UI\Icons::get('copy', 14); ?></span>
                        <span class="wpdmpp-go__copy-ok"><?php echo \WPDMPP\UI\Icons::get('check', 14); ?></span>
                    </button>
                </h2>
                <div class="wpdmpp-go__id-meta">
                    <span class="wpdmpp-go__badge wpdmpp-go__badge--<?php echo esc_attr($wpdmpp_status_meta[0]); ?>">
                        <?php echo \WPDMPP\UI\Icons::get($wpdmpp_status_meta[1], 14); ?>
                        <?php echo esc_html($order_status); ?>
                    </span>
                    <?php if ($txn) { ?>
                        <span class="wpdmpp-go__txn" title="<?php echo esc_attr($txn); ?>">
                            <?php echo \WPDMPP\UI\Icons::get('credit-card', 13); ?>
                            <?php printf(esc_html__('Txn %s', 'wpdm-premium-packages'), esc_html($txn)); ?>
                        </span>
                    <?php } ?>
                </div>
            </div>

            <div class="wpdmpp-go__hero">
                <span class="wpdmpp-go__hero-label"><?php echo esc_html($hero_label); ?></span>
                <span class="wpdmpp-go__hero-amount<?php echo $is_refunded ? ' is-refunded' : ''; ?>">
                    <span class="wpdm-sr-only"><?php _e('Order total:', 'wpdm-premium-packages'); ?> </span><?php echo wpdmpp_price_format($f_total); ?>
                </span>
            </div>
        </div>

        <!-- ── Action cluster ── -->
        <div class="wpdmpp-go__order-actions">
            <?php if ($is_completed) { ?>
                <button class="wpdmpp-go__btn wpdmpp-go__btn--ghost" id="edit-billing" data-toggle="modal" data-target="#billing-modal">
                    <?php echo \WPDMPP\UI\Icons::get('pencil', 16); ?> <span><?php _e("Edit Billing", "wpdm-premium-packages"); ?></span>
                </button>
                <a class="wpdmpp-go__btn wpdmpp-go__btn--ghost" href="#"
                   onclick="window.open('?id=<?php echo esc_attr($order_id); ?>&amp;wpdminvoice=1','<?php esc_attr_e("Invoice", "wpdm-premium-packages"); ?>','height=720, width=800, toolbar=0'); return false;">
                    <?php echo \WPDMPP\UI\Icons::get('file-text', 16); ?> <span><?php _e('Invoice', 'wpdm-premium-packages'); ?></span>
                </a>
            <?php } ?>
            <a class="wpdmpp-go__btn wpdmpp-go__btn--ghost wpdmpp-go__btn--exit" href="<?php echo esc_url(home_url('/?exitgo=1')); ?>">
                <?php echo \WPDMPP\UI\Icons::get('arrow-left', 16); ?> <span><?php _e('Exit', 'wpdm-premium-packages'); ?></span>
            </a>
        </div>

        <!-- ── Meta strip ── -->
        <div class="wpdmpp-go__meta">
            <?php if ($order_date) { ?>
                <div class="wpdmpp-go__chip">
                    <span class="wpdmpp-go__chip-i"><?php echo \WPDMPP\UI\Icons::get('calendar', 18); ?></span>
                    <span class="wpdmpp-go__chip-txt">
                        <span class="wpdmpp-go__chip-label"><?php _e('Date', 'wpdm-premium-packages'); ?></span>
                        <span class="wpdmpp-go__chip-val"><?php echo esc_html($order_date); ?></span>
                    </span>
                </div>
            <?php } ?>

            <?php if ($pay_method) { ?>
                <div class="wpdmpp-go__chip">
                    <span class="wpdmpp-go__chip-i"><?php echo \WPDMPP\UI\Icons::get('credit-card', 18); ?></span>
                    <span class="wpdmpp-go__chip-txt">
                        <span class="wpdmpp-go__chip-label"><?php _e('Payment', 'wpdm-premium-packages'); ?></span>
                        <span class="wpdmpp-go__chip-val"><?php echo esc_html($pay_method); ?></span>
                    </span>
                </div>
            <?php } ?>

            <?php if ($bill_name || $bill_email) { ?>
                <div class="wpdmpp-go__chip">
                    <span class="wpdmpp-go__chip-i"><?php echo \WPDMPP\UI\Icons::get('user-circle', 18); ?></span>
                    <span class="wpdmpp-go__chip-txt">
                        <span class="wpdmpp-go__chip-label"><?php _e('Billed to', 'wpdm-premium-packages'); ?></span>
                        <span class="wpdmpp-go__chip-val"><?php echo esc_html($bill_name ?: $bill_email); ?></span>
                        <?php if ($bill_name && $bill_email) { ?>
                            <a class="wpdmpp-go__chip-sub" href="mailto:<?php echo esc_attr($bill_email); ?>"><?php echo esc_html($bill_email); ?></a>
                        <?php } ?>
                    </span>
                </div>
            <?php } ?>

            <?php if ($order->getExpireDate() > 0) {
                $exp_expired = $order->isExpired();
                $exp_label   = $exp_expired ? __('Expired', 'wpdm-premium-packages') : ($order->hasAutoRenew() ? __('Renews', 'wpdm-premium-packages') : __('Access until', 'wpdm-premium-packages'));
                $exp_icon    = $order->hasAutoRenew() && ! $exp_expired ? 'redo' : 'clock';
                ?>
                <div class="wpdmpp-go__chip wpdmpp-go__chip--warn">
                    <span class="wpdmpp-go__chip-i"><?php echo \WPDMPP\UI\Icons::get($exp_icon, 18); ?></span>
                    <span class="wpdmpp-go__chip-txt">
                        <span class="wpdmpp-go__chip-label"><?php echo esc_html($exp_label); ?></span>
                        <span class="wpdmpp-go__chip-val"><?php echo esc_html($order->getFormattedExpireDate()); ?></span>
                    </span>
                </div>
            <?php } ?>
        </div>

        <!-- ── Line items ── -->
        <div class="wpdmpp-go__items">
            <div class="wpdmpp-go__items-head">
                <span class="wpdmpp-go__eyebrow"><?php _e('Items', 'wpdm-premium-packages'); ?></span>
                <span class="wpdmpp-go__count"><?php printf(esc_html(_n('%d item', '%d items', $item_count, 'wpdm-premium-packages')), $item_count); ?></span>
            </div>

            <div class="wpdmpp-go__item-list" role="list">
                <?php
                foreach ($items as $item) {
                    $ditem = get_post($item['pid']);
                    $deleted = false;

                    if ( ! is_object( $ditem ) ) {
                        $deleted            = true;
                        $ditem              = new stdClass();
                        $ditem->ID          = 0;
                        $ditem->post_title  = __('[Item Deleted]', 'wpdm-premium-packages');
                    }

                    $meta           = get_post_meta($ditem->ID, 'wpdmpp_list_opts', true);
                    $discount_r     = $item['role_discount'];
                    $prices         = 0;
                    $variations     = "";
                    $discount       = $discount_r;
                    $_variations    = isset($item['variations']) ? maybe_unserialize($item['variations']) : [];

                    if (is_array($_variations)) {
                        foreach ($_variations as $vr) {
                            $variations .= ($variations ? ' &middot; ' : '') . esc_html($vr['name']) . ': +' . $csign_before . number_format(floatval($vr['price']), 2) . $csign_after;
                            $prices     += number_format(floatval($vr['price']), 2, ".", "");
                        }
                    }

                    $itotal         = number_format(((($item['price'] + $prices) * $item['quantity']) - $discount - $item['coupon_discount']), 2, ".", "");
                    $download_link  = \WPDMPP\WPDMPremiumPackage::customerDownloadURL( $item['pid'], $order_id );
                    $licenseurl     = home_url("/?task=getlicensekey&file={$item['pid']}&oid={$order_id}");

                    // Build the line-item meta line (variations + qty/unit microcopy).
                    $meta_line = $variations;
                    if ((int) $item['quantity'] > 1) {
                        $qty_bit = sprintf(
                            /* translators: 1: quantity, 2: unit price */
                            esc_html__('Qty %1$s &times; %2$s', 'wpdm-premium-packages'),
                            (int) $item['quantity'],
                            wpdmpp_price_format($item['price'])
                        );
                        $meta_line .= ($meta_line ? ' &middot; ' : '') . $qty_bit;
                    }

                    // Product tile: featured image, else tinted icon, else deleted marker.
                    $thumb = $ditem->ID ? get_the_post_thumbnail_url($ditem->ID, 'thumbnail') : '';
                    if ($deleted) {
                        $tile = '<div class="wpdmpp-go__tile wpdmpp-go__tile--deleted">' . \WPDMPP\UI\Icons::get('times-circle', 22) . '</div>';
                    } elseif ($thumb) {
                        $tile = '<div class="wpdmpp-go__tile"><img src="' . esc_url($thumb) . '" alt="' . esc_attr($ditem->post_title) . '" loading="lazy"></div>';
                    } else {
                        $tile = '<div class="wpdmpp-go__tile wpdmpp-go__tile--icon">' . \WPDMPP\UI\Icons::get('layers', 22) . '</div>';
                    }

                    // ── Per-item actions (downloads / license) — only for completed orders ──
                    $actions_html = '';
                    $indvd_html   = '';

                    if ($is_completed) {
                        // License key button.
                        $licenseg = '';
                        if (get_post_meta($item['pid'], '__wpdm_enable_license_key', true) === 1) {
                            $key_icon = \WPDMPP\UI\Icons::get('key', 16);
                            $licenseg = <<<LIC
<a id="lic_{$item['pid']}_{$order_id}_btn" onclick="return getkey('{$item['pid']}','{$order_id}', '#'+this.id);" class="wpdmpp-go__icon-btn" title="License key" data-placement="top" data-toggle="popover" href="#">{$key_icon}</a>
LIC;
                        }

                        // Resolve the customer's actual file selection for this item.
                        $files  = maybe_unserialize(get_post_meta($ditem->ID, '__wpdm_files', true));
                        $cart   = $order->getCartData();
                        $sfiles = isset($cart[$item['pid']]['files']) ? $cart[$item['pid']]['files'] : array();
                        $sfiles = is_array($sfiles) ? array_keys($sfiles) : array();
                        $cfiles = array();

                        foreach ($sfiles as $fID) {
                            if (isset($files[$fID])) {
                                $cfiles[$fID] = $files[$fID];
                            }
                        }
                        if (count($cfiles) > 0) {
                            $files = $cfiles;
                        }
                        if (! is_array($files)) {
                            $files = array();
                        }

                        // Build the multi-file list (rendered into the #dpop modal on demand).
                        $indf = "";
                        if (count($files) > 1) {
                            foreach ($files as $ind => $ff) {
                                $data          = get_post_meta($ditem->ID, '__wpdm_fileinfo', true);
                                $title         = isset($data[$ind], $data[$ind]['title']) ? $data[$ind]['title'] : basename($ff);
                                $download_icon = \WPDMPP\UI\Icons::get('download', 16);
                                $indf         .= "<a class='wpdmpp-go__file-row ttip' title='" . esc_attr__('Click to download', 'wpdm-premium-packages') . "' href='{$download_link}&ind={$ind}'><span>" . esc_html($title) . "</span> {$download_icon}</a>";
                            }
                            $indvd_html = "<div id='indvd-{$ditem->ID}' class='wpdmpp-go__indvd' style='display:none;'><div class='wpdmpp-go__file-list'>{$indf}</div></div>";
                        }

                        $show_download_button = (
                            // Multiple files and multi-file download is not disabled, or a single file.
                            (count($files) > 1 && ! (int) get_wpdmpp_option('disable_multi_file_download', 0))
                            || (count($files) === 1)
                        );

                        $dl_label  = \WPDMPP\UI\Icons::get('download', 16);
                        $dl_text   = esc_html__('Download', 'wpdm-premium-packages');
                        $download_btn = '';
                        if ($show_download_button) {
                            $download_btn = "<a href='{$download_link}' class='wpdmpp-go__btn wpdmpp-go__btn--dl'>{$dl_label}<span>{$dl_text}</span></a>";
                        }

                        $list_btn = '';
                        if (count($files) > 1) {
                            $list_icon = \WPDMPP\UI\Icons::get('list', 16);
                            $list_title = esc_attr__('All files', 'wpdm-premium-packages');
                            $list_btn = "<a class='wpdmpp-go__icon-btn wpdmpp-go__icon-btn--list' href='#' title='{$list_title}' data-toggle='modal' data-target='#dpop' onclick=\"jQuery('#dpop .modal-body').html(jQuery('#indvd-{$ditem->ID}').html());\">{$list_icon}</a>";
                        }

                        $single_items_actions = apply_filters("wpdmpp_order_item_details_frontend", "", $order, $ditem);

                        $actions_html = $download_btn . $list_btn . $licenseg . $single_items_actions;
                    }
                    ?>
                    <div class="wpdmpp-go__item<?php echo $deleted ? ' is-deleted' : ''; ?>" role="listitem">
                        <?php echo $tile; ?>
                        <div class="wpdmpp-go__item-body">
                            <span class="wpdmpp-go__item-name"><?php echo esc_html($ditem->post_title); ?></span>
                            <?php if ($meta_line) { ?>
                                <span class="wpdmpp-go__item-meta"><?php echo $meta_line; ?></span>
                            <?php } ?>
                        </div>
                        <div class="wpdmpp-go__item-end">
                            <span class="wpdmpp-go__item-total"><?php echo wpdmpp_price_format($itotal); ?></span>
                            <?php if ($is_completed && $actions_html !== '') { ?>
                                <div class="wpdmpp-go__item-actions"><?php echo $actions_html; ?></div>
                            <?php } elseif (! $is_completed) { ?>
                                <span class="wpdmpp-go__item-pending">&mdash;</span>
                            <?php } ?>
                        </div>
                    </div>
                    <?php
                    echo $indvd_html;

                    $order_item = apply_filters("wpdmpp_order_item", "", $item);
                    if ($order_item != '') {
                        echo '<div class="wpdmpp-go__item-extra">' . $order_item . '</div>';
                    }
                }
                ?>
            </div>
        </div>

        <!-- ── Financial summary ── -->
        <div class="wpdmpp-go__summary">
            <dl class="wpdmpp-go__ledger">
                <div class="wpdmpp-go__ledger-row">
                    <dt><?php _e('Subtotal', 'wpdm-premium-packages'); ?></dt>
                    <dd><?php echo wpdmpp_price_format($f_subtotal); ?></dd>
                </div>

                <?php if ($f_discount > 0) { ?>
                    <div class="wpdmpp-go__ledger-row wpdmpp-go__ledger-row--discount">
                        <dt>
                            <?php _e('Discount', 'wpdm-premium-packages'); ?>
                            <?php if ($order->getCouponCode()) { ?>
                                <span class="wpdmpp-go__coupon"><?php echo \WPDMPP\UI\Icons::get('ticket', 12); ?> <?php echo esc_html($order->getCouponCode()); ?></span>
                            <?php } ?>
                        </dt>
                        <dd>&minus;<?php echo wpdmpp_price_format($f_discount); ?></dd>
                    </div>
                <?php } ?>

                <?php if ($f_tax > 0) { ?>
                    <div class="wpdmpp-go__ledger-row">
                        <dt><?php _e('Tax', 'wpdm-premium-packages'); ?></dt>
                        <dd><?php echo wpdmpp_price_format($f_tax); ?></dd>
                    </div>
                <?php } ?>

                <div class="wpdmpp-go__ledger-row wpdmpp-go__ledger-row--total">
                    <dt>
                        <?php if ($is_completed) { echo \WPDMPP\UI\Icons::get('check-circle', 16); } ?>
                        <?php _e('Total', 'wpdm-premium-packages'); ?>
                    </dt>
                    <dd><?php echo wpdmpp_price_format($f_total); ?></dd>
                </div>
            </dl>
        </div>

        <!-- ── File list modal (behaviour unchanged) ── -->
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
        $vdlink         = __("If you still want to complete this order ", "wpdm-premium-packages");
        $vdlink_expired = sprintf(__("If you want to get continuous support and update for another %d days", "wpdm-premium-packages"), $wpdmpp_settings['order_validity_period']);
        $pnow           = __("Pay Now", "wpdm-premium-packages");
        $pnow_expired   = __("Renew Now", "wpdm-premium-packages");

        // ── Pay / Renew footer (non-completed orders only) ──
        if (! $is_completed) {
            $pnow_icon = 'credit-card';
            if ($order_status == 'Expired') {
                $vdlink    = $vdlink_expired;
                $pnow      = $pnow_expired;
                $pnow_icon = 'redo';
            }
            $purl = home_url('/?pay_now=' . $order_id);
            ?>
            <div class="wpdmpp-go__pay">
                <div class="wpdmpp-go__pay-copy">
                    <span class="wpdmpp-go__pay-i"><?php echo \WPDMPP\UI\Icons::get('clock', 18); ?></span>
                    <span class="wpdmpp-go__pay-text"><?php echo esc_html($vdlink); ?></span>
                </div>
                <div id="proceed_<?php echo esc_attr($order_id); ?>" class="wpdmpp-go__pay-action">
                    <a class="wpdmpp-go__btn wpdmpp-go__btn--success" onclick="return proceed2payment_<?php echo esc_attr($order_id); ?>(this)" href="#">
                        <?php echo \WPDMPP\UI\Icons::get($pnow_icon, 16); ?> <span><?php echo esc_html($pnow); ?></span>
                    </a>
                </div>
            </div>
            <script>
                function proceed2payment_<?php echo $order_id; ?>(ob){
                    jQuery('#proceed_<?php echo $order_id; ?>').html('<?php echo addslashes(\WPDMPP\UI\Icons::spinner(16)); ?> <?php echo esc_js(__('Processing…', 'wpdm-premium-packages')); ?>');
                    jQuery.post('<?php echo $purl; ?>',{action:'wpdmpp_payment_intent', order_id:'<?php echo $order_id; ?>'},function(res){
                        jQuery('#proceed_<?php echo $order_id; ?>').html(res);
                    });
                    return false;
                }
            </script>
            <?php
        }

        $homeurl = home_url('/');
        ?>
    </div>

    <script>
        jQuery(function ($) {
            $('.wpdmpp-go__copy').off('click.gocopy').on('click.gocopy', function () {
                var $b = $(this), val = $b.attr('data-copy') || '';
                var done = function () {
                    $b.addClass('is-copied');
                    setTimeout(function () { $b.removeClass('is-copied'); }, 1500);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(val).then(done).catch(done);
                } else {
                    var t = $('<textarea>').val(val).css({position: 'fixed', opacity: 0}).appendTo('body');
                    t[0].select();
                    try { document.execCommand('copy'); } catch (e) {}
                    t.remove();
                    done();
                }
                return false;
            });
        });
    </script>

    <?php //include wpdm_tpl_path('partials/order-notes.php', WPDMPP_TPL_DIR);

}
