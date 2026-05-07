<?php
if(!defined("ABSPATH")) die("Shit happens!");
global $wpdb;
$uid = wpdm_query_var('id', 'int');
$customer = get_user_by('id', $uid);

?>
<div class="w3eden payout-entries">
    <?php
    $menus = [
        ['link' => "edit.php?post_type=wpdmpro&page=customers", "name" => __("All Customers", "wpdm-premium-packages"), "active" => false],
        ['link' => "#", "name" => __("Customer Profile", "wpdm-premium-packages"), "active" => true],
    ];

    WPDM()->admin->pageHeader(esc_attr__( "Customers", "wpdm-premium-packages" ), 'user-graduate fas color-purple', $menus);
    ?>

    <div class="wpdm-admin-page-content" id="wpdm-wrapper-panel">
        <div class="panel-body">


            <div class="container">
                <div class="row">
                    <div class="col-md-3">
                        <div class="panel panel-default">
                            <div class="panel-body">
                                <?= is_object($customer) ? get_avatar($customer->user_email, 512):''; ?>
                            </div>
                        </div>
                        <h2><?php echo is_object($customer) ? esc_html($customer->display_name) . "<a href='user-edit.php?user_id=" . (int)$customer->ID . "' class='pull-right text-muted'>" . \WPDMPP\UI\Icons::get('edit', 16) . "</a>" : esc_html__( 'User Delete / Not Found', 'wpdm-premium-packages' ) ; ?></h2>
                        <div class="list-group">
                            <?php foreach ($tabs as $view => $_tab){ ?>
                                <a href="edit.php?post_type=wpdmpro&page=customers&view=<?php echo esc_attr($view); ?>&id=<?php echo (int)$uid; ?>" class="list-group-item <?php echo $tab === $view ? 'active' : ''; ?>"><?php echo esc_html($_tab['name']); ?></a>
                            <?php } ?>
                            <a href="#" data-target="#wppmsg-to-author" data-user="<?php echo (defined('PM_BASE_DIR')) ? esc_attr(\PrivateMessage\__\__Crypt::encrypt($uid)) : ''; ?>" data-toggle="modal" class="list-group-item"><?php esc_html_e( 'Send Message', 'download-manager' ); ?></a>
                        </div>
                        <?php do_action("wpdm_customer_profile_admin_sidebar_top", $customer); ?>
                        <?php if (is_object($customer)) { ?>
                        <hr/>
                        <div class="panel panel-default card-plain">
                            <div class="panel-heading"><?php esc_html_e( 'Member Since', 'download-manager' ); ?></div>
                            <div class="panel-body"><?php echo esc_html(wp_date(get_option('date_format')." ".get_option('time_format'), strtotime($customer->user_registered))); ?></div>
                        </div>
                        <div class="panel panel-default card-plain">
                            <div class="panel-heading"><?php esc_html_e( 'Email', 'download-manager' ); ?></div>
                            <div class="panel-body"><?php echo esc_html($customer->user_email); ?></div>
                        </div>
                        <?php } ?>
                        <?php do_action("wpdm_customer_profile_admin_sidebar_bottom", $customer); ?>
                    </div>
                    <div class="col-md-9">
                        <div id="wpdmdd-profile-content">
                             <?php call_user_func($tabs[$tab]['callback']); ?>
                        </div>
                    </div>
                </div>
            </div>



        </div>
    </div>

    <?php if(defined('PM_BASE_DIR')) {
        ?>
        <script src="<?=PM_ASSET_URL ?>js/wppmsg.js"></script>
        <?php
        include PM_BASE_DIR.'src/Message/views/pm-modal-form.php';
    } else {
        ?>
        <div class="modal" tabindex="-1" role="dialog" id="wppmsg-to-author">
            <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title p-0 m-0"><?= __("Send Message", "wpdm-premium-packages"); ?></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'wpdm-premium-packages' ); ?>"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">

                        <p><?=esc_attr__( 'You need the WordPress Private Message plugin to active this feature!', 'download-manager' );?></p>

                    </div>
                    <div class="modal-footer bg-light d-flex">
                        <button type="button" class="btn btn-default" data-dismiss="modal"><?php _e( 'Cancel', 'wpdm-premium-packages' ); ?></button>
                        <a target="_blank" href="https://www.wpdownloadmanager.com/download/wordpress-private-message/" class="btn btn-success flex-grow-1"><?php _e('Get Private Message Plugin', "wpdm-premium-packages") ?></a>
                    </div>
                </div>
            </div>

        </div>
        <?php
    }
    ?>

</div>
