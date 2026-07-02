<?php
/**
 * Setup Wizard - Basics step.
 *
 * @package WPDMPP\Admin\Setup
 *
 * @var array $settings Stored plugin settings.
 */

defined('ABSPATH') || exit;
?>
<form method="post" class="basics-step">
    <?php wp_nonce_field('wpdmpp-setup'); ?>

    <input class="sw" id="billing_address" type="checkbox" name="_wpdmpp_settings[billing_address]" <?php if (isset($settings['billing_address']) && $settings['billing_address'] == 1) echo 'checked=checked'; ?> value="1">
    <label for="billing_address"><span><?php esc_html_e("Ask Billing Address When Checkout", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">A customer must provide billing info ( Name, Address, Email, Phone etc. ) before checkout.</p>
    <hr />

    <input class="sw" id="guest_checkout" type="checkbox" name="_wpdmpp_settings[guest_checkout]" <?php if (isset($settings['guest_checkout']) && $settings['guest_checkout'] == 1) echo 'checked=checked'; ?> value="1">
    <label for="guest_checkout"><span><?php esc_html_e("Enable Guest Checkout", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">Customers can purchase the product without signing up. Just collect Email and Name during checkout.</p>
    <hr />

    <input class="sw" id="guest_download" type="checkbox" name="_wpdmpp_settings[guest_download]" <?php if (isset($settings['guest_download']) && $settings['guest_download'] == 1) echo 'checked=checked'; ?> value="1">
    <label for="guest_download"><span><?php esc_html_e("Enable Guest Download", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">Let customers download the purchased product without signing up. To access the download user must provide order id and order email ( the email used for checkout )</p>
    <hr />

    <input class="sw" id="wpdmpp_after_addtocart_redirect" type="checkbox" name="_wpdmpp_settings[wpdmpp_after_addtocart_redirect]" <?php if (isset($settings['wpdmpp_after_addtocart_redirect']) && $settings['wpdmpp_after_addtocart_redirect'] == 1) echo "checked='checked'"; ?> value="1">
    <label for="wpdmpp_after_addtocart_redirect"><span><?php esc_html_e("Redirect to shopping cart after a product is added to the cart", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">Redirects the user to the cart page after clicking Add To Cart button. If the option is disabled user stays on the product page and can continue shopping from there.</p>
    <hr />

    <input class="sw" id="tax_calculation" type="checkbox" name="_wpdmpp_settings[tax][enable]" <?php if (isset($settings['tax']['enable']) && $settings['tax']['enable'] == 1) echo "checked='checked'"; ?> value="1">
    <label for="tax_calculation"><span><?php esc_html_e("Enable tax calculation", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">Enables taxes on purchases. After this quick setup you can add tax rates for specific countries and/or states/provinces from Premium Package tax settings page.</p>
    <hr />

    <p class="wpdmpp-setup-actions">
        <input type="submit" class="button button-primary" value="<?php esc_attr_e("Let's go!", 'wpdm-premium-packages'); ?>" name="save_step" />
    </p>
</form>
