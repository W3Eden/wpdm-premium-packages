<?php
/**
 * Rate Limiter for WPDM Premium Packages
 *
 * Provides rate limiting functionality to prevent brute-force attacks
 * on guest order lookup, license validation, and other sensitive endpoints.
 *
 * @package WPDMPP
 * @since 6.3.0
 */

namespace WPDMPP\Libs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RateLimiter {

	/**
	 * Check if the current request is rate limited
	 *
	 * @param string $action     Unique identifier for the action being rate limited
	 * @param int    $max_attempts Maximum number of attempts allowed
	 * @param int    $window     Time window in seconds
	 * @param string $identifier Optional custom identifier (defaults to IP address)
	 *
	 * @return bool True if rate limited (should block), false if allowed
	 */
	public static function isLimited( $action, $max_attempts = 5, $window = 900, $identifier = '' ) {
		$identifier = $identifier ?: self::getClientIP();
		$key        = self::getKey( $action, $identifier );
		$data       = get_transient( $key );

		if ( false === $data ) {
			return false;
		}

		return $data['count'] >= $max_attempts;
	}

	/**
	 * Record an attempt for rate limiting
	 *
	 * @param string $action     Unique identifier for the action
	 * @param int    $window     Time window in seconds
	 * @param string $identifier Optional custom identifier (defaults to IP address)
	 *
	 * @return int Current attempt count
	 */
	public static function recordAttempt( $action, $window = 900, $identifier = '' ) {
		$identifier = $identifier ?: self::getClientIP();
		$key        = self::getKey( $action, $identifier );
		$data       = get_transient( $key );

		if ( false === $data ) {
			$data = array(
				'count'      => 0,
				'first_attempt' => time(),
			);
		}

		$data['count']++;
		$data['last_attempt'] = time();

		set_transient( $key, $data, $window );

		return $data['count'];
	}

	/**
	 * Check if limited and record attempt in one call
	 *
	 * @param string $action      Unique identifier for the action
	 * @param int    $max_attempts Maximum attempts allowed
	 * @param int    $window      Time window in seconds
	 * @param string $identifier  Optional custom identifier
	 *
	 * @return array ['limited' => bool, 'attempts' => int, 'remaining' => int, 'retry_after' => int]
	 */
	public static function check( $action, $max_attempts = 5, $window = 900, $identifier = '' ) {
		$identifier = $identifier ?: self::getClientIP();
		$key        = self::getKey( $action, $identifier );
		$data       = get_transient( $key );

		if ( false === $data ) {
			$data = array(
				'count'         => 0,
				'first_attempt' => time(),
			);
		}

		$is_limited = $data['count'] >= $max_attempts;

		// Only record attempt if not already limited
		if ( ! $is_limited ) {
			$data['count']++;
			$data['last_attempt'] = time();
			set_transient( $key, $data, $window );
		}

		// Calculate retry_after (seconds until rate limit resets)
		$retry_after = 0;
		if ( $is_limited && isset( $data['first_attempt'] ) ) {
			$retry_after = ( $data['first_attempt'] + $window ) - time();
			$retry_after = max( 0, $retry_after );
		}

		return array(
			'limited'     => $is_limited,
			'attempts'    => $data['count'],
			'remaining'   => max( 0, $max_attempts - $data['count'] ),
			'retry_after' => $retry_after,
		);
	}

	/**
	 * Clear rate limit for a specific action and identifier
	 *
	 * @param string $action     Action identifier
	 * @param string $identifier Optional custom identifier
	 */
	public static function clear( $action, $identifier = '' ) {
		$identifier = $identifier ?: self::getClientIP();
		$key        = self::getKey( $action, $identifier );
		delete_transient( $key );
	}

	/**
	 * Get remaining attempts
	 *
	 * @param string $action      Action identifier
	 * @param int    $max_attempts Maximum attempts allowed
	 * @param string $identifier  Optional custom identifier
	 *
	 * @return int Remaining attempts
	 */
	public static function getRemaining( $action, $max_attempts = 5, $identifier = '' ) {
		$identifier = $identifier ?: self::getClientIP();
		$key        = self::getKey( $action, $identifier );
		$data       = get_transient( $key );

		if ( false === $data ) {
			return $max_attempts;
		}

		return max( 0, $max_attempts - $data['count'] );
	}

	/**
	 * Generate transient key for rate limiting
	 *
	 * @param string $action     Action identifier
	 * @param string $identifier Client identifier (IP, user ID, etc.)
	 *
	 * @return string Transient key
	 */
	private static function getKey( $action, $identifier ) {
		// Hash the identifier to prevent issues with special characters and long IPs (IPv6)
		$hash = md5( $identifier );
		return 'wpdmpp_rl_' . sanitize_key( $action ) . '_' . substr( $hash, 0, 12 );
	}

	/**
	 * Get client IP address
	 *
	 * @return string Client IP address
	 */
	public static function getClientIP() {
		$ip = '';

		// Check for various proxy headers (in order of reliability)
		$headers = array(
			'HTTP_CF_CONNECTING_IP',     // Cloudflare
			'HTTP_X_REAL_IP',            // Nginx proxy
			'HTTP_X_FORWARDED_FOR',      // Standard proxy header
			'REMOTE_ADDR',               // Direct connection
		);

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$ip = $_SERVER[ $header ];
				break;
			}
		}

		// Handle comma-separated IPs (X-Forwarded-For can contain multiple)
		if ( strpos( $ip, ',' ) !== false ) {
			$ips = explode( ',', $ip );
			$ip  = trim( $ips[0] );
		}

		// Validate IP address
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return $ip;
		}

		// Fallback to REMOTE_ADDR
		return isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
	}

	/**
	 * Get rate limit error response for JSON APIs
	 *
	 * @param int    $retry_after Seconds until rate limit resets
	 * @param string $message     Optional custom message
	 *
	 * @return array Error response array
	 */
	public static function getErrorResponse( $retry_after = 0, $message = '' ) {
		if ( empty( $message ) ) {
			$message = __( 'Too many requests. Please try again later.', 'wpdm-premium-packages' );
		}

		return array(
			'status'      => 'ERROR',
			'error'       => 'RATE_LIMITED',
			'message'     => $message,
			'retry_after' => $retry_after,
		);
	}

	/**
	 * Send rate limit headers
	 *
	 * @param int $limit     Maximum requests allowed
	 * @param int $remaining Remaining requests
	 * @param int $reset     Timestamp when limit resets
	 */
	public static function sendHeaders( $limit, $remaining, $reset ) {
		if ( ! headers_sent() ) {
			header( 'X-RateLimit-Limit: ' . (int) $limit );
			header( 'X-RateLimit-Remaining: ' . (int) $remaining );
			header( 'X-RateLimit-Reset: ' . (int) $reset );
		}
	}
}
