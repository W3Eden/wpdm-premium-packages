<?php
/**
 * Rates typed in by the administrator.
 *
 * The provider of last resort, and the only one that works on a site with no
 * outbound HTTP or no API key. It is also the escape hatch when a remote feed is
 * wrong for a particular pair: a manual rate always wins, because a human who has
 * checked their bank statement is a better authority than a mid-market feed.
 *
 * @package WPDMPP\Currency\Providers
 * @since   7.2.0
 */

namespace WPDMPP\Currency\Providers;

use WPDMPP\Currency\RateProviderInterface;

defined('ABSPATH') || exit;

class ManualRateProvider implements RateProviderInterface
{
    public const ID = 'manual';

    /**
     * Where the admin-entered rates live.
     */
    private const OPTION = '__wpdmpp_manual_rates';

    /**
     * @inheritDoc
     */
    public function getId(): string
    {
        return self::ID;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return __('Manual rates', 'wpdm-premium-packages');
    }

    /**
     * Configured as soon as a single rate has been entered.
     *
     * @inheritDoc
     */
    public function isConfigured(): bool
    {
        return count($this->getRates()) > 0;
    }

    /**
     * @inheritDoc
     */
    public function fetchRates(string $base, array $quotes): array
    {
        $stored = $this->getRates();
        $rates  = [];

        foreach ($quotes as $quote) {
            $quote = strtoupper($quote);

            if ($quote === $base) {
                $rates[$quote] = 1.0;
                continue;
            }

            $key = $base . '_' . $quote;
            if (isset($stored[$key]) && (float) $stored[$key] > 0) {
                $rates[$quote] = (float) $stored[$key];
                continue;
            }

            // A rate entered the other way round is just as good inverted, which
            // saves the admin entering both directions of every pair.
            $inverse = $quote . '_' . $base;
            if (isset($stored[$inverse]) && (float) $stored[$inverse] > 0) {
                $rates[$quote] = 1 / (float) $stored[$inverse];
            }
        }

        return [
            'success' => true,
            'rates'   => $rates,
            'error'   => '',
        ];
    }

    /**
     * All admin-entered rates, keyed BASE_QUOTE.
     *
     * @return array<string, float>
     */
    public function getRates(): array
    {
        $rates = get_option(self::OPTION, []);

        return is_array($rates) ? $rates : [];
    }

    /**
     * Record a rate for one pair.
     *
     * @param string $base
     * @param string $quote
     * @param float  $rate  Units of $quote per 1 $base. Zero clears the entry.
     *
     * @return bool
     */
    public function setRate(string $base, string $quote, float $rate): bool
    {
        $base  = strtoupper(trim($base));
        $quote = strtoupper(trim($quote));

        if ($base === '' || $quote === '' || $base === $quote) {
            return false;
        }

        $rates = $this->getRates();
        $key   = $base . '_' . $quote;

        if ($rate > 0) {
            $rates[$key] = $rate;
        } else {
            unset($rates[$key]);
        }

        return update_option(self::OPTION, $rates, false);
    }
}
