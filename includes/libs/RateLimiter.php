<?php
/**
 * Legacy Rate Limiter
 *
 * Provides backward compatibility bridge to new Security\RateLimiter.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Security\RateLimiter as NewRateLimiter;

if (!defined('ABSPATH')) {
    exit;
}

class RateLimiter
{
    /**
     * Check if the current request is rate limited
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::isLimited()
     * @param string $action      Unique identifier for the action
     * @param int    $max_attempts Maximum number of attempts allowed
     * @param int    $window      Time window in seconds
     * @param string $identifier  Optional custom identifier
     * @return bool True if rate limited
     */
    public static function isLimited($action, $max_attempts = 5, $window = 900, $identifier = '')
    {
        return NewRateLimiter::isLimited($action, $max_attempts, $window, $identifier);
    }

    /**
     * Record an attempt for rate limiting
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::recordAttempt()
     * @param string $action     Unique identifier for the action
     * @param int    $window     Time window in seconds
     * @param string $identifier Optional custom identifier
     * @return int Current attempt count
     */
    public static function recordAttempt($action, $window = 900, $identifier = '')
    {
        return NewRateLimiter::recordAttempt($action, $window, $identifier);
    }

    /**
     * Check if limited and record attempt in one call
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::check()
     * @param string $action       Unique identifier for the action
     * @param int    $max_attempts Maximum attempts allowed
     * @param int    $window       Time window in seconds
     * @param string $identifier   Optional custom identifier
     * @return array
     */
    public static function check($action, $max_attempts = 5, $window = 900, $identifier = '')
    {
        return NewRateLimiter::check($action, $max_attempts, $window, $identifier);
    }

    /**
     * Clear rate limit for a specific action and identifier
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::clear()
     * @param string $action     Action identifier
     * @param string $identifier Optional custom identifier
     */
    public static function clear($action, $identifier = '')
    {
        NewRateLimiter::clear($action, $identifier);
    }

    /**
     * Get remaining attempts
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::getRemaining()
     * @param string $action       Action identifier
     * @param int    $max_attempts Maximum attempts allowed
     * @param string $identifier   Optional custom identifier
     * @return int Remaining attempts
     */
    public static function getRemaining($action, $max_attempts = 5, $identifier = '')
    {
        return NewRateLimiter::getRemaining($action, $max_attempts, $identifier);
    }

    /**
     * Get client IP address
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::getClientIP()
     * @return string Client IP address
     */
    public static function getClientIP()
    {
        return NewRateLimiter::getClientIP();
    }

    /**
     * Get rate limit error response for JSON APIs
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::getErrorResponse()
     * @param int    $retry_after Seconds until rate limit resets
     * @param string $message     Optional custom message
     * @return array Error response array
     */
    public static function getErrorResponse($retry_after = 0, $message = '')
    {
        return NewRateLimiter::getErrorResponse($retry_after, $message);
    }

    /**
     * Send rate limit headers
     *
     * @deprecated 7.0.0 Use \WPDMPP\Security\RateLimiter::sendHeaders()
     * @param int $limit     Maximum requests allowed
     * @param int $remaining Remaining requests
     * @param int $reset     Timestamp when limit resets
     */
    public static function sendHeaders($limit, $remaining, $reset)
    {
        NewRateLimiter::sendHeaders($limit, $remaining, $reset);
    }
}
