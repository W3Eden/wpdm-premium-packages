<?php
/**
 * Setup Wizard - HTML footer.
 *
 * @package WPDMPP\Admin\Setup
 *
 * @var string $step Current step slug.
 */

defined('ABSPATH') || exit;
?>
<?php if ('basics' === $step) : ?>
    <a class="wpdmpp-return-to-dashboard" href="<?php echo esc_url(admin_url()); ?>"><?php esc_html_e('Not right now', 'wpdm-premium-packages'); ?></a>
<?php elseif ('ready' === $step) : ?>
    <a class="wpdmpp-return-to-dashboard" href="<?php echo esc_url(admin_url()); ?>"><?php esc_html_e('Return to your dashboard', 'wpdm-premium-packages'); ?></a>
<?php endif; ?>
</body>
</html>
