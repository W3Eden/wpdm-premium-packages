<?php
/**
 * Template for displaying active Payment Methods in cart checkout page.
 *
 * This template can be overridden by copying it to yourtheme/download-manager/checkout-cart/checkout-payment-methods.php.
 *
 * @version     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

global $payment_methods;
?>

<div class="card" id="csp">
    <div class="card-header"><?php echo __("Select Payment Method:", "wpdm-premium-packages"); ?></div>
    <div class="list-group-flush payment-gateway-list">
    <?php
    $settings           = maybe_unserialize(get_option('_wpdmpp_settings'));
    $payment_methods    = apply_filters('payment_method', $payment_methods);
    if (!empty($settings['pmorders']) && is_array($settings['pmorders'])) {
        $sorted = [];
        foreach ($settings['pmorders'] as $pm) {
            if (in_array($pm, $payment_methods, true)) $sorted[] = $pm;
        }
        foreach ($payment_methods as $pm) {
            if (!in_array($pm, $sorted, true)) $sorted[] = $pm;
        }
        $payment_methods = $sorted;
    }
    $index = 0;
    foreach ($payment_methods as $payment_method) {

        $gateway = \WPDMPP\Payment\PaymentService::instance()->getGateway(strtolower($payment_method));

        if ( $gateway ) {
            $enables = get_wpdmpp_option("{$payment_method}/enabled", 0, 'int');
            if ( $enables === 1 || (current_user_can('manage_options') && $enables === 2)) {
                $index++;
                $gatewayName        = $gateway->getTitle();
                $name               = get_wpdmpp_option($payment_method . '/title', $gatewayName);
                $name               = $name == '' ? $payment_method : $name;
                $name               = strstr($name,"://")?"<img src='$name' alt='{$gatewayName}' />":$name;
                $name               = str_replace("[logo]", $gateway->getIcon(), $name);
                $payment_method_lc = strtolower($payment_method);
                $pg_item_class = "payment-gateway-item payment-gateway-{$payment_method_lc} index-$index";
                $pg_item_class = apply_filters("wpdmpp_payment_gateway_item_class", $pg_item_class);
                $row_id = "__PM_{$payment_method}";
	            $logo = "<img class='float-right' width='24' src='" . esc_url($gateway->getIcon()) . "' alt='{$payment_method}' />";
                // If you are editing this file, keep the radio input field name same as no, "payment_method"
                echo '<label class="list-group-item '.$pg_item_class.'" id="'.$row_id.'"><input class="wpdm-radio mr-3" type="radio" name="payment_method" '.checked($payment_methods[0], $payment_method, false).' value="' . $payment_method . '" > <span class="grateway-name">' . $name . '</span> '.$logo.'</label>';

            }
        }
    }
    ?>
    </div>
</div>
