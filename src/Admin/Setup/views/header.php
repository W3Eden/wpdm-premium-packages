<?php
/**
 * Setup Wizard - HTML header.
 *
 * @package WPDMPP\Admin\Setup
 */

defined('ABSPATH') || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title><?php esc_html_e('Premium Package &rsaquo; Setup Wizard', 'wpdm-premium-packages'); ?></title>
    <?php wp_print_scripts('wpdmpp-wizard'); ?>
    <?php do_action('admin_print_styles'); ?>
    <?php do_action('admin_head'); ?>
</head>
<body class="wpdmpp-setup">
<h1 id="wpdmpp-logo">
    <a href="https://www.wpdownloadmanager.com/download/premium-package-wordpress-digital-store-solution/">
        <img src="<?php echo WPDMPP_BASE_URL . "/assets/images/download-manager-logo-v4.png"; ?>" alt="Premium Package" />
    </a>
</h1>
