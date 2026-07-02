<?php
/**
 * Setup Wizard - Pages step.
 *
 * Ensures the required cart/purchases/guest-orders pages exist and lets the
 * user assign them.
 *
 * @package WPDMPP\Admin\Setup
 *
 * @var array $settings Stored plugin settings.
 */

defined('ABSPATH') || exit;

global $wpdb;

if (!$cart_page_id = $wpdb->get_var("select id from {$wpdb->prefix}posts where post_type='page' AND post_content like '%[wpdmpp_cart]%'")) {
    $cart_page_id = wp_insert_post(array('post_title' => 'Cart', 'post_content' => '[wpdmpp_cart]', 'post_type' => 'page', 'post_status' => 'publish'));
}
if (!$orders_page_id = $wpdb->get_var("select id from {$wpdb->prefix}posts where post_type='page' AND post_content like '%[wpdmpp_purchases]%'")) {
    $orders_page_id = wp_insert_post(array('post_title' => 'Purchases', 'post_content' => '[wpdmpp_purchases]', 'post_type' => 'page', 'post_status' => 'publish'));
}
if (!$guest_orders_page_id = $wpdb->get_var("select id from {$wpdb->prefix}posts where post_type='page' AND post_content like '%[wpdmpp_guest_orders]%'")) {
    $guest_orders_page_id = wp_insert_post(array('post_title' => 'Guest Orders', 'post_content' => '[wpdmpp_guest_orders]', 'post_type' => 'page', 'post_status' => 'publish'));
}
?>
<form method="post" class="pages-step">
    <?php wp_nonce_field('wpdmpp-setup'); ?>

    <label><?php esc_html_e("Cart Page", "wpdm-premium-packages"); ?></label><br>
    <?php
    $args = array(
        'show_option_none' => __('None Selected', 'wpdm-premium-packages'),
        'name'             => '_wpdmpp_settings[page_id]',
        'selected'         => isset($settings['page_id']) && $settings['page_id'] != "" ? $settings['page_id'] : $cart_page_id
    );
    wp_dropdown_pages($args);
    ?>
    <p class="option-note-no-pad">This page will show cart items with prices, tax info, payment options and billing info. Customers checkout from this page. The <code>[wpdmpp_cart]</code> shortcode must be on this page.</p>
    <hr/>

    <label><?php esc_html_e("Orders / Purchases Page", "wpdm-premium-packages"); ?></label><br>
    <?php
    $args = array(
        'name'             => '_wpdmpp_settings[orders_page_id]',
        'show_option_none' => __('None Selected', 'wpdm-premium-packages'),
        'selected'         => isset($settings['orders_page_id']) && $settings['orders_page_id'] != "" ? $settings['orders_page_id'] : $orders_page_id
    );
    wp_dropdown_pages($args);
    ?>
    <p class="option-note-no-pad">Orders page is optional if you have User Dashboard ( <code>[wpdm_user_dashboard flaturl=0]</code> ) Page, becasue User Dashboard page has a tab that lists all orders. This page lists all purchases by current ( logged in ) customer. The <code>[wpdmpp_purchases]</code> shortcode must be on this page.</p>
    <hr/>

    <?php if (isset($settings['guest_download'])): ?>
        <div class="guest-orders-page">
            <label><?php esc_html_e("Guest Order Page", "wpdm-premium-packages"); ?></label><br>
            <?php
            $args = array(
                'name'             => '_wpdmpp_settings[guest_order_page_id]',
                'show_option_none' => __('None Selected', 'wpdm-premium-packages'),
                'selected'         => isset($settings['guest_order_page_id']) && $settings['guest_order_page_id'] != "" ? $settings['guest_order_page_id'] : $guest_orders_page_id
            );
            wp_dropdown_pages($args);
            ?>
        </div>
        <p class="option-note-no-pad">When guest checkout and download option is enabled, the guest customer ( didn't sign up ) can download product and invoice from here. The <code>[wpdm-pp-guest-orders]</code> shortcode should be on this page.</p>
        <hr />
    <?php endif; ?>

    <label><?php esc_html_e("Continue Shopping URL", "wpdm-premium-packages"); ?></label><br/>
    <input type="text" class="form-control" name="_wpdmpp_settings[continue_shopping_url]" size="50" id="continue_shopping_url" value="<?php echo isset($settings['continue_shopping_url']) && $settings['continue_shopping_url'] != '' ? $settings['continue_shopping_url'] : home_url(); ?>"/>
    <p class="option-note-no-pad">Cart page and cart widget have a "Continue Shopping" button. That button will link to this URL.</p>
    <hr />

    <p class="wpdmpp-setup-actions">
        <input type="submit" class="button button-primary" value="<?php esc_attr_e("Continue", 'wpdm-premium-packages'); ?>" name="save_step" />
    </p>
</form>
