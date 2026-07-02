<?php
/**
 * Setup Wizard - Payment step.
 *
 * @package WPDMPP\Admin\Setup
 *
 * @var array $settings Stored plugin settings.
 */

defined('ABSPATH') || exit;
?>
<form method="post" class="payment-step">
    <?php wp_nonce_field('wpdmpp-setup'); ?>

    <input class="sw" id="paypal" type="checkbox" name="_wpdmpp_settings[PayPal][enabled]" <?php if (isset($settings['PayPal']['enabled']) && $settings['PayPal']['enabled'] == 1) echo 'checked=checked'; ?> value="1">
    <label for="paypal"><span><?php esc_html_e("PayPal", "wpdm-premium-packages"); ?></span></label><br/>

    <div class="gateway-settings-paypal hidden">

        <label><?php esc_html_e('PayPal Mode', 'wpdm-premium-packages'); ?></label>
        <select class='form-control' name="_wpdmpp_settings[PayPal][Paypal_mode]">
            <option value="live" <?php selected($settings['PayPal']['Paypal_mode'] ?? '', 'live'); ?>><?php esc_html_e('Live', 'wpdm-premium-packages'); ?></option>
            <option value="sandbox" <?php selected($settings['PayPal']['Paypal_mode'] ?? '', 'sandbox'); ?>><?php esc_html_e('Sandbox', 'wpdm-premium-packages'); ?></option>
        </select><br /><br />

        <label><?php esc_html_e("Title", "wpdm-premium-packages"); ?></label>
        <input type="text" class="form-control" name="_wpdmpp_settings[PayPal][title]" size="50"
               value="<?php echo isset($settings['PayPal']['title']) && $settings['PayPal']['title'] != '' ? $settings['PayPal']['title'] : 'PayPal'; ?>"/><br />

        <label><?php esc_html_e("PayPal Email", "wpdm-premium-packages"); ?></label>
        <input type="email" class="form-control" name="_wpdmpp_settings[PayPal][Paypal_email]" size="50"
               value="<?php echo isset($settings['PayPal']['Paypal_email']) && $settings['PayPal']['Paypal_email'] != '' ? $settings['PayPal']['Paypal_email'] : ''; ?>"/><br />

        <label><?php esc_html_e("Cancel URL", "wpdm-premium-packages"); ?></label>
        <input type="url" class="form-control" name="_wpdmpp_settings[PayPal][cancel_url]" size="50"
               value="<?php echo isset($settings['PayPal']['cancel_url']) && $settings['PayPal']['cancel_url'] != '' ? $settings['PayPal']['cancel_url'] : ''; ?>"/><br />

        <label><?php esc_html_e("Return URL", "wpdm-premium-packages"); ?></label>
        <input type="text" class="form-control" name="_wpdmpp_settings[PayPal][return_url]" size="50"
               value="<?php echo isset($settings['PayPal']['return_url']) && $settings['PayPal']['return_url'] != '' ? $settings['PayPal']['return_url'] : ''; ?>"/><br />

        <label><?php esc_html_e("Checkout Page Logo URL", "wpdm-premium-packages"); ?></label>
        <input type="url" class="form-control" name="_wpdmpp_settings[PayPal][Paypal_image_url]" size="50"
               value="<?php echo isset($settings['PayPal']['Paypal_image_url']) && $settings['PayPal']['Paypal_image_url'] != '' ? $settings['PayPal']['Paypal_image_url'] : ''; ?>"/>
    </div>
    <hr />

    <input class="sw" id="testpay" type="checkbox" name="_wpdmpp_settings[TestPay][enabled]" <?php if (isset($settings['TestPay']['enabled']) && $settings['TestPay']['enabled'] == 1) echo 'checked=checked'; ?> value="1">
    <label for="testpay"><span><?php esc_html_e("Test Pay", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">Only for testing purpose.</p>
    <div class="gateway-settings-testpay hidden">

        <label><?php esc_html_e("Title", "wpdm-premium-packages"); ?></label>
        <input type="text" class="form-control" name="_wpdmpp_settings[TestPay][title]" size="50"
               value="<?php echo isset($settings['TestPay']['title']) && $settings['TestPay']['title'] != '' ? $settings['TestPay']['title'] : 'Test Pay'; ?>"/><br />

        <label><?php esc_html_e("Cancel URL", "wpdm-premium-packages"); ?></label>
        <input type="url" class="form-control" name="_wpdmpp_settings[TestPay][cancel_url]" size="50"
               value="<?php echo isset($settings['TestPay']['cancel_url']) && $settings['TestPay']['cancel_url'] != '' ? $settings['TestPay']['cancel_url'] : ''; ?>"/><br />

        <label><?php esc_html_e("Return URL", "wpdm-premium-packages"); ?></label>
        <input type="url" class="form-control" name="_wpdmpp_settings[TestPay][return_url]" size="50"
               value="<?php echo isset($settings['TestPay']['return_url']) && $settings['TestPay']['return_url'] != '' ? $settings['TestPay']['return_url'] : ''; ?>"/>
    </div>
    <hr />

    <input class="sw" id="chequepay" type="checkbox" name="_wpdmpp_settings[Cheque][enabled]" <?php if (isset($settings['Cheque']['enabled']) && $settings['Cheque']['enabled'] == 1) echo 'checked=checked'; ?> value="1">
    <label for="chequepay"><span><?php esc_html_e("Pay with Cheque", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">Collect payments from customers offline.</p>
    <div class="gateway-settings-chequepay hidden">

        <label><?php esc_html_e("Title", "wpdm-premium-packages"); ?></label>
        <input type="text" class="form-control" name="_wpdmpp_settings[Cheque][title]" size="50"
               value="<?php echo isset($settings['Cheque']['title']) && $settings['Cheque']['title'] != '' ? $settings['Cheque']['title'] : 'Pay with Cheque'; ?>"/>
    </div>
    <hr />

    <input class="sw" id="cashpay" type="checkbox" name="_wpdmpp_settings[Cash][enabled]" <?php if (isset($settings['Cash']['enabled']) && $settings['Cash']['enabled'] == 1) echo "checked='checked'"; ?> value="1">
    <label for="cashpay"><span><?php esc_html_e("Pay with Cash", "wpdm-premium-packages"); ?></span></label><br/>
    <p class="option-note">Collect payments from customers offline.</p>
    <div class="gateway-settings-cashpay hidden">

        <label><?php esc_html_e("Title", "wpdm-premium-packages"); ?></label>
        <input type="text" class="form-control" name="_wpdmpp_settings[Cash][title]" size="50"
               value="<?php echo isset($settings['Cash']['title']) && $settings['Cash']['title'] != '' ? $settings['Cash']['title'] : 'Pay with Cash'; ?>"/>
    </div>
    <hr />

    <label><?php esc_html_e('Currency', 'wpdm-premium-packages'); ?></label>
    <?php \WPDMPP\Core\CurrencyService::getInstance()->getCurrencyDropdown(array('name' => '_wpdmpp_settings[currency]', 'selected' => (isset($settings['currency']) ? $settings['currency'] : ''))); ?>
    <hr />

    <label><?php esc_html_e('Currency Sign Position', 'wpdm-premium-packages');
        $settings['currency_position'] = isset($settings['currency_position']) ? $settings['currency_position'] : 'before';
        ?></label>
    <select class='form-control wpdmpp-currecy-position-dropdown' name="_wpdmpp_settings[currency_position]">
        <option value="before" <?php selected($settings['currency_position'], 'before'); ?>><?php esc_html_e('Before - $99', 'wpdm-premium-packages'); ?></option>
        <option value="after" <?php selected($settings['currency_position'], 'after'); ?>><?php esc_html_e('After - 99$', 'wpdm-premium-packages'); ?></option>
    </select>
    <hr />

    <p class="wpdmpp-setup-actions">
        <input type="submit" class="button button-primary" value="<?php esc_attr_e("Continue", 'wpdm-premium-packages'); ?>" name="save_step" />
    </p>
</form>
