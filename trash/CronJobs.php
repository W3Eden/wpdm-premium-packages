<?php
/**
 * Legacy Cron Jobs Handler
 *
 * Provides backward compatibility bridge to new CronJobService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Core\Jobs\CronJobService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Core\Jobs\CronJobService;
use WPDMPP\Core\Jobs\OrderRenewalNotificationJob;
use WPDMPP\Core\Jobs\IncompleteOrderCleanupJob;
use WPDMPP\Core\Jobs\DailySalesSummaryJob;

if (!defined('ABSPATH')) {
    exit;
}

class CronJobs
{
    /**
     * Get the new CronJobService instance
     *
     * @return CronJobService
     */
    public static function service(): CronJobService
    {
        return CronJobService::getInstance();
    }

    /**
     * Constructor - delegates to new service
     *
     * @deprecated 7.0.0 Use CronJobService::register()
     */
    function __construct()
    {
        // Register the new service
        self::service()->register();

        // Keep legacy WP cron scheduling for backward compatibility
        add_filter('cron_schedules', [$this, 'interval']);
        add_action('init', [$this, 'legacySchedule']);
    }

    /**
     * Add six_hourly cron interval
     *
     * @param array $schedules Existing schedules
     * @return array Modified schedules
     */
    function interval($schedules)
    {
        if (!isset($schedules['six_hourly'])) {
            $schedules['six_hourly'] = [
                'interval' => 21600, // 6 hours
                'display' => esc_html__('Every 6 hours'),
            ];
        }
        return $schedules;
    }

    /**
     * Schedule legacy WP cron events
     */
    function legacySchedule()
    {
        // Only schedule if not already scheduled
        if (!wp_next_scheduled('wpdmpp_notify_to_renew')) {
            wp_schedule_event(time() + 1800, 'six_hourly', 'wpdmpp_notify_to_renew');
        }

        if (!wp_next_scheduled('wpdmpp_delete_incomplete_order')) {
            wp_schedule_event(time() + 3600, 'six_hourly', 'wpdmpp_delete_incomplete_order');
        }

        if (!wp_next_scheduled('wpdmpp_daily_sales_summary')) {
            wp_schedule_event(time() + 3600, 'six_hourly', 'wpdmpp_daily_sales_summary');
        }
    }

    /**
     * URL-triggered renewal notification cron
     *
     * @deprecated 7.0.0 Use CronJobService
     */
    function orderRenewalNotificationCron()
    {
        if (wpdm_query_var('ornc') === WPDM()->cronJob->cronKey()) {
            $this->notifyToRenew();
        }
    }

    /**
     * Notify customers about expiring orders
     *
     * @deprecated 7.0.0 Use OrderRenewalNotificationJob
     */
    function notifyToRenew()
    {
        $job = new OrderRenewalNotificationJob();
        $job->handle([]);
    }

    /**
     * Delete incomplete/processing orders
     *
     * @deprecated 7.0.0 Use IncompleteOrderCleanupJob
     */
    function deleteIncompleteOrders()
    {
        $job = new IncompleteOrderCleanupJob();
        $job->handle([]);
    }

    /**
     * URL-triggered daily sales summary
     *
     * @deprecated 7.0.0 Use CronJobService
     */
    function runDailySalesSummery()
    {
        if (wpdm_query_var('wpdmppcron') === WPDM()->cronJob->cronKey()) {
            $this->dailySalesSummery();
        }
    }

    /**
     * Send daily sales summary email
     *
     * @deprecated 7.0.0 Use DailySalesSummaryJob
     */
    function dailySalesSummery()
    {
        $job = new DailySalesSummaryJob();
        $job->handle([]);
    }

    // =========================================
    // Static convenience methods
    // =========================================

    /**
     * Manually run renewal notifications
     *
     * @return bool
     */
    public static function runRenewalNotifications()
    {
        return self::service()->runJob(OrderRenewalNotificationJob::class);
    }

    /**
     * Manually run incomplete order cleanup
     *
     * @return bool
     */
    public static function runIncompleteOrderCleanup()
    {
        return self::service()->runJob(IncompleteOrderCleanupJob::class);
    }

    /**
     * Manually run daily sales summary
     *
     * @return bool
     */
    public static function runDailySalesSummary()
    {
        return self::service()->runJob(DailySalesSummaryJob::class);
    }

    /**
     * Get job statistics
     *
     * @return array
     */
    public static function getStatistics()
    {
        return self::service()->getStatistics();
    }

    /**
     * Cancel a scheduled job
     *
     * @param string $code Job code
     * @return bool
     */
    public static function cancelJob($code)
    {
        return self::service()->cancelJob($code);
    }
}

new CronJobs();
