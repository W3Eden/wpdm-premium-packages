<?php
/**
 * Find guest order form template
 *
 * This template can be overridden by copying it to yourtheme/download-manager/partials/guest-order-search-form.php.
 *
 * @version     1.0.1
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

?>
<div id="gonotice"></div>
<form method="post" id="goform">
    <input type="hidden" name="__wpdmpp_go_nonce" value="<?php echo wp_create_nonce(NONCE_KEY); ?>" />
    <div class="card card-default mb-3">
        <div class="card-header text-lg"><?php _e('Guest Order Access','wpdm-premium-packages'); ?></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label><?php _e('Order Email:','wpdm-premium-packages'); ?></label>
                        <input type="email" required="required" id="goemail" name="__wpdmpp_go[email]" class="form-control" value="<?php echo \WPDM\__\Session::get('order_email'); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label><?php _e('Order ID:','wpdm-premium-packages'); ?></label>
                        <input type="text" required="required" id="goorder" name="__wpdmpp_go[order]" value="<?php echo \WPDM\__\Session::get('guest_order'); ?>" class="form-control" />
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer text-right">
            <button class="btn btn-primary btn-sm" id="goproceed">
                <?php _e('Proceed','wpdm-premium-packages'); ?> &nbsp; <?php echo \WPDMPP\UI\Icons::get('chevron-right', 16); ?>
            </button>
        </div>
    </div>
</form>
<script>
    jQuery(function($){
        var goerrors = [];
        goerrors['nosess'] = "<?php esc_attr_e('Session was expired. Please try again','wpdm-premium-packages'); ?>";
        goerrors['noordr'] = "<?php esc_attr_e('Order not found, Please re-check your info','wpdm-premium-packages'); ?>";
        goerrors['nogues'] = "<?php esc_attr_e('Order is already associated with an account. Please login using that account to get access','wpdm-premium-packages'); ?>";
        goerrors['ratelimit'] = "<?php esc_attr_e('Too many attempts. Please try again in {minutes} minute(s).','wpdm-premium-packages'); ?>";

        $('#goform').submit(function(){
            var gop = $('#goproceed').html();
            $('#goproceed').html("<?php echo \WPDMPP\UI\Icons::spinner(16); ?>");
            $(this).ajaxSubmit({
                success: function(res){
                    if(res.match(/nosess/))  $('#gonotice').html('<div class="alert alert-danger">' + goerrors['nosess'] + '</div>');
                    else if(res.match(/noordr/))  $('#gonotice').html('<div class="alert alert-danger">' + goerrors['noordr'] + '</div>');
                    else if(res.match(/nogues/))  $('#gonotice').html('<div class="alert alert-danger">' + goerrors['nogues'] + '</div>');
                    else if(res.match(/^ratelimit:/)) {
                        var seconds = parseInt(res.split(':')[1]) || 60;
                        var minutes = Math.ceil(seconds / 60);
                        $('#gonotice').html('<div class="alert alert-warning"><?php echo \WPDMPP\UI\Icons::get('clock', 16); ?> ' + goerrors['ratelimit'].replace('{minutes}', minutes) + '</div>');
                    }
                    else if(res.match(/success/)) { location.href = '<?php echo esc_url( wpdmpp_guest_order_page() ); ?>'; gop = "<?php echo \WPDMPP\UI\Icons::spinner(16); ?>"; }
                    $('#goproceed').html(gop);
                }
            });
            return false;
        });
    });
</script>
