<?php
/**
 * Setup Wizard - Final "Ready!" step.
 *
 * @package WPDMPP\Admin\Setup
 */

defined('ABSPATH') || exit;
?>
<div class="setup-complete">
    <h1><?php esc_html_e("🎉 You're ready to start selling downloads!", 'wpdm-premium-packages'); ?></h1>
    <div class="well">
        <div class="media">
            <div class="pull-right">
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=wpdmpro')); ?>" class="btn btn-info">
                    <?php esc_html_e('Add a download', 'wpdm-premium-packages'); ?>
                </a>
            </div>
            <div class="media-body">
                <h3 class="cta-heading"><?php esc_html_e('Create your first product', 'wpdm-premium-packages'); ?></h3>
                <?php esc_html_e("You're ready to add your first download.", 'wpdm-premium-packages'); ?>
            </div>
        </div>
    </div>

    <div class="well">
        <div class="media">
            <div class="pull-right">
                <a href="<?php echo esc_url("https://www.wpdownloadmanager.com/docsfor/premium-package/"); ?>" class="btn btn-info">
                    <?php esc_html_e('Documentation', 'wpdm-premium-packages'); ?>
                </a>
            </div>
            <div class="media-body">
                <h3 class="cta-heading"><?php esc_html_e('Want to learn more?', 'wpdm-premium-packages'); ?></h3>
                <?php esc_html_e("Read Premium Package documentation.", 'wpdm-premium-packages'); ?>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="well">
                <div class="media">
                    <div class="media-body">
                        <h3 class="cta-heading"><?php esc_html_e('Verse', 'wpdm-premium-packages'); ?></h3>
                        <p><?php echo \WPDMPP\UI\Icons::get('gift', 16); ?> <?php esc_html_e("A Free Digital Shop WordPress Theme for Premium Package.", 'wpdm-premium-packages'); ?></p>
                        <a href="<?php echo esc_url("https://www.wpdownloadmanager.com/download/verse-wordpress-theme-for-digital-shop/"); ?>" class="btn btn-success btn-block">
                            <?php esc_html_e('Get it now!', 'wpdm-premium-packages'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="well">
                <div class="media">
                    <div class="media-body">
                        <h3 class="cta-heading"><?php esc_html_e('Explore Free Add-ons', 'wpdm-premium-packages'); ?></h3>
                        <p><?php esc_html_e("There are lots of free add-ons to extend Premium Package.", 'wpdm-premium-packages'); ?></p>
                        <a href="<?php echo esc_url("https://www.wpdownloadmanager.com/downloads/free-add-ons/"); ?>" class="btn btn-success btn-block">
                            <?php esc_html_e('Free Add-ons!', 'wpdm-premium-packages'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
