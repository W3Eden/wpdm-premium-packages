<?php
/**
 * Daily exchange rate refresh.
 *
 * @package WPDMPP\Core\Jobs
 * @since   7.2.0
 */

namespace WPDMPP\Core\Jobs;

use WPDM\__\Jobs\Job;
use WPDMPP\Currency\ExchangeRateService;

defined('ABSPATH') || exit;

class ExchangeRateRefreshJob extends Job
{
    /**
     * Unique code, so re-scheduling replaces rather than duplicates.
     */
    public const CODE = 'wpdmpp_exchange_rate_refresh';

    /**
     * Fetch and store a rate snapshot.
     *
     * Runs on a short interval but does its own once-a-day check, matching the
     * daily sales job: a site with unreliable cron gets several chances to fire
     * each day without spending several days' worth of a provider's quota.
     *
     * @param object|array $data Job payload.
     *
     * @return bool
     */
    public function handle($data): bool
    {
        $service = ExchangeRateService::getInstance();

        // A single-currency store has nothing to convert, so leave the provider
        // alone entirely rather than burning quota on a request nobody reads.
        if (!$service->requiresRates()) {
            $this->log('Only one currency in use; skipping rate refresh');
            return true;
        }

        $lastRun = (int) get_option('__wpdmpp_rates_last_attempt', 0);
        if ($lastRun > 0 && (time() - $lastRun) < 12 * HOUR_IN_SECONDS) {
            $this->log('Rates were refreshed recently; skipping');
            return true;
        }

        update_option('__wpdmpp_rates_last_attempt', time(), false);

        $result = $service->refresh();

        if (empty($result['success'])) {
            // Report the failure but return true: a provider outage is not a job
            // defect, and retrying immediately would not help. The previous rates
            // stay in place and the staleness warning surfaces it in admin.
            $this->log('Rate refresh failed: ' . $result['message']);
            update_option('__wpdmpp_rates_last_error', $result['message'], false);

            return true;
        }

        delete_option('__wpdmpp_rates_last_error');
        $this->log($result['message']);

        // Keep the snapshot history bounded; the newest row per pair is always kept.
        $service->prune();

        return true;
    }

    /**
     * Register the recurring job.
     *
     * @return int|false
     */
    public static function schedule()
    {
        if (!class_exists('\WPDM\__\CronJob')) {
            return false;
        }

        return \WPDM\__\CronJob::create(
            self::class,
            [],
            0,                  // start now
            0,                  // repeat indefinitely
            6 * HOUR_IN_SECONDS,
            'premium-packages',
            5,
            3,
            self::CODE
        );
    }

    /**
     * @return string
     */
    public static function getName(): string
    {
        return 'Exchange Rate Refresh';
    }
}
