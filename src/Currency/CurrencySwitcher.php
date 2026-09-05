<?php
/**
 * Storefront currency switcher.
 *
 * @package WPDMPP\Currency
 * @since   7.3.0
 */

namespace WPDMPP\Currency;

use WPDMPP\Core\CurrencyService;

defined('ABSPATH') || exit;

class CurrencySwitcher
{
    /**
     * @var CurrencySwitcher|null
     */
    private static $instance = null;

    /**
     * @var bool
     */
    private bool $registered = false;

    private function __construct()
    {
    }

    /**
     * @return CurrencySwitcher
     */
    public static function getInstance(): CurrencySwitcher
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * @return void
     */
    public function register(): void
    {
        if ($this->registered) {
            return;
        }
        $this->registered = true;

        add_shortcode('wpdmpp_currency_switcher', [$this, 'render']);
        add_action('wp_ajax_wpdmpp_switch_currency', [$this, 'ajaxSwitch']);
        add_action('wp_ajax_nopriv_wpdmpp_switch_currency', [$this, 'ajaxSwitch']);
    }

    /**
     * Render the switcher.
     *
     * Renders nothing at all when there is nothing to choose between — a single
     * currency, or rates too stale to price against. An inert control that cannot
     * change anything is worse than no control.
     *
     * @param array $atts
     *
     * @return string
     */
    public function render($atts = []): string
    {
        $presentment = PresentmentService::getInstance();

        if (!$presentment->isEnabled()) {
            return '';
        }

        $available = $presentment->getAvailable();
        if (count($available) < 2) {
            return '';
        }

        $atts = shortcode_atts([
            'label' => __('Currency', 'wpdm-premium-packages'),
            'style' => 'select',
        ], (array) $atts, 'wpdmpp_currency_switcher');

        $current         = $presentment->getCurrent();
        $currencyService = CurrencyService::getInstance();
        $id              = 'wpdmpp-currency-' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <div class="wpdmpp-currency-switcher w3eden" data-current="<?php echo esc_attr($current); ?>">
            <?php if ($atts['label'] !== '') : ?>
                <label for="<?php echo esc_attr($id); ?>" class="wpdmpp-currency-switcher__label">
                    <?php echo esc_html($atts['label']); ?>
                </label>
            <?php endif; ?>
            <select id="<?php echo esc_attr($id); ?>" class="wpdmpp-currency-switcher__select form-control">
                <?php foreach ($available as $code) : ?>
                    <?php $symbol = $currencyService->getCurrencySymbol($code); ?>
                    <option value="<?php echo esc_attr($code); ?>" <?php selected($current, $code); ?>>
                        <?php echo esc_html($symbol !== '' && $symbol !== $code ? $code . ' (' . $symbol . ')' : $code); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="wpdmpp-currency-switcher__msg" aria-live="polite"></span>
        </div>
        <script>
            (function () {
                var root = document.currentScript.parentNode;
                var select = root.querySelector('.wpdmpp-currency-switcher__select');
                var msg = root.querySelector('.wpdmpp-currency-switcher__msg');
                if (!select) { return; }

                select.addEventListener('change', function () {
                    var chosen = select.value;
                    select.disabled = true;
                    msg.textContent = <?php echo wp_json_encode(__('Updating…', 'wpdm-premium-packages')); ?>;

                    var body = new URLSearchParams();
                    body.append('action', 'wpdmpp_switch_currency');
                    body.append('currency', chosen);
                    body.append('_wpnonce', <?php echo wp_json_encode(wp_create_nonce('wpdmpp_switch_currency')); ?>);

                    fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: body
                    }).then(function (r) { return r.json(); }).then(function (res) {
                        if (res && res.success) {
                            // Prices are rendered server side, so the page has to be
                            // re-fetched for the new currency to take effect.
                            window.location.reload();
                            return;
                        }
                        msg.textContent = (res && res.data && res.data.message) ? res.data.message : '';
                        select.value = root.getAttribute('data-current');
                        select.disabled = false;
                    }).catch(function () {
                        msg.textContent = <?php echo wp_json_encode(__('Could not change currency.', 'wpdm-premium-packages')); ?>;
                        select.value = root.getAttribute('data-current');
                        select.disabled = false;
                    });
                });
            })();
        </script>
        <style>
            .wpdmpp-currency-switcher { display: inline-flex; align-items: center; gap: 8px; }
            .wpdmpp-currency-switcher__label { font-size: 13px; color: #64748b; margin: 0; }
            .wpdmpp-currency-switcher__select { width: auto; min-width: 92px; }
            .wpdmpp-currency-switcher__msg { font-size: 12px; color: #94a3b8; }
        </style>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Accept a currency change.
     *
     * @return void
     */
    public function ajaxSwitch(): void
    {
        if (!check_ajax_referer('wpdmpp_switch_currency', '_wpnonce', false)) {
            wp_send_json_error(['message' => __('Your session expired. Please reload the page.', 'wpdm-premium-packages')]);
        }

        $code        = strtoupper(sanitize_text_field($_POST['currency'] ?? ''));
        $presentment = PresentmentService::getInstance();

        // A cart in progress fixes the currency; changing it now would re-price
        // items the shopper has already decided on.
        if ($presentment->getCartLockedCurrency() !== null && $presentment->getCartLockedCurrency() !== $code) {
            wp_send_json_error([
                'message' => __('Empty your cart before changing currency.', 'wpdm-premium-packages'),
            ]);
        }

        if (!$presentment->setCurrent($code)) {
            wp_send_json_error([
                'message' => __('That currency is not available.', 'wpdm-premium-packages'),
            ]);
        }

        wp_send_json_success(['currency' => $code]);
    }
}
