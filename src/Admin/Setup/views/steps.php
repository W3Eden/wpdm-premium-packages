<?php
/**
 * Setup Wizard - step indicator list.
 *
 * @package WPDMPP\Admin\Setup
 *
 * @var array  $steps   Steps definition (slug => ['name' => ...]).
 * @var string $current Current step slug.
 */

defined('ABSPATH') || exit;

$step_keys = array_keys($steps);
$current_index = array_search($current, $step_keys);
?>
<ul class="wpdmpp-setup-steps">
    <?php foreach ($steps as $step_key => $step) : ?>
        <li class="<?php
        if ($step_key === $current) {
            echo 'current';
        } elseif ($current_index > array_search($step_key, $step_keys)) {
            echo 'completed';
        }
        ?>"><?php echo esc_html($step['name']); ?></li>
    <?php endforeach; ?>
</ul>
