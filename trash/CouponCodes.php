<?php
/**
 * Legacy Coupon Codes Class
 *
 * Provides backward compatibility bridge to new CouponService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Coupon\CouponService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Coupon\CouponService;

if (!defined('ABSPATH')) {
    exit;
}

class CouponCodes
{
    /**
     * Constructor - registers hooks
     */
    public function __construct()
    {
        add_action('wp_ajax_wpdmpp_apply_coupon', [$this, 'applyCouponAjax']);
        add_action('wp_ajax_nopriv_wpdmpp_apply_coupon', [$this, 'applyCouponAjax']);
        add_action('wp_ajax_wpdmpp_remove_coupon', [$this, 'removeCouponAjax']);
        add_action('wp_ajax_nopriv_wpdmpp_remove_coupon', [$this, 'removeCouponAjax']);
    }

    /**
     * Get the new CouponService instance
     *
     * @return CouponService|null
     */
    public static function service(): ?CouponService
    {
        if (class_exists(CouponService::class)) {
            return CouponService::getInstance();
        }
        return null;
    }

    /**
     * Validate coupon
     *
     * @param string $code
     * @param float  $cartTotal
     * @param array  $cartItems
     * @param string $email
     * @return array
     */
    public static function validateCoupon($code, $cartTotal = 0, $cartItems = [], $email = ''): array
    {
        $service = self::service();
        if ($service) {
            return $service->validateCoupon($code, $cartTotal, $cartItems, $email);
        }

        global $wpdb;

        $coupon = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ahm_coupons WHERE code = %s",
            $code
        ));

        if (!$coupon) {
            return ['valid' => false, 'error' => 'Coupon not found'];
        }

        // Check expiration
        if ($coupon->expire_date > 0 && $coupon->expire_date < time()) {
            return ['valid' => false, 'error' => 'Coupon has expired'];
        }

        // Check usage limit
        if ($coupon->usage_limit > 0 && $coupon->used >= $coupon->usage_limit) {
            return ['valid' => false, 'error' => 'Coupon usage limit reached'];
        }

        // Calculate discount
        $discount = 0;
        if ($coupon->type === 'percent') {
            $discount = $cartTotal * ($coupon->discount / 100);
        } else {
            $discount = (float) $coupon->discount;
        }

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
        ];
    }

    /**
     * Apply coupon AJAX handler
     */
    public function applyCouponAjax(): void
    {
        $code = wpdm_query_var('code', 'txt');
        $cartTotal = wpdmpp_get_cart_subtotal();
        $cartItems = wpdmpp_get_cart_data();

        $result = self::validateCoupon($code, $cartTotal, $cartItems);

        if ($result['valid']) {
            $this->storeCoupon($code, $result['discount']);
            wp_send_json_success([
                'message' => __('Coupon applied successfully!', 'wpdm-premium-packages'),
                'discount' => $result['discount'],
            ]);
        } else {
            wp_send_json_error([
                'message' => $result['error'] ?? __('Invalid coupon code', 'wpdm-premium-packages'),
            ]);
        }
    }

    /**
     * Remove coupon AJAX handler
     */
    public function removeCouponAjax(): void
    {
        $this->removeCoupon();
        wp_send_json_success([
            'message' => __('Coupon removed', 'wpdm-premium-packages'),
        ]);
    }

    /**
     * Store applied coupon
     *
     * @param string $code
     * @param float  $discount
     */
    public function storeCoupon($code, $discount): void
    {
        $service = self::service();
        if ($service) {
            $service->applyCoupon($code, wpdmpp_get_cart_subtotal(), wpdmpp_get_cart_data());
            return;
        }

        $cartId = $this->getCartId();
        update_option('__wpdmpp_cart_coupon_' . $cartId, [
            'code' => $code,
            'discount' => $discount,
        ], false);
    }

    /**
     * Remove applied coupon
     */
    public function removeCoupon(): void
    {
        $service = self::service();
        if ($service) {
            $service->removeCoupon();
            return;
        }

        $cartId = $this->getCartId();
        delete_option('__wpdmpp_cart_coupon_' . $cartId);
    }

    /**
     * Get applied coupon
     *
     * @return array|null
     */
    public static function getAppliedCoupon(): ?array
    {
        $service = self::service();
        if ($service) {
            $coupon = $service->getAppliedCoupon();
            return $coupon ? $coupon->toArray() : null;
        }

        $cartId = self::getCartIdStatic();
        $coupon = get_option('__wpdmpp_cart_coupon_' . $cartId, null);
        return is_array($coupon) ? $coupon : null;
    }

    /**
     * Get cart ID
     *
     * @return string
     */
    private function getCartId(): string
    {
        return self::getCartIdStatic();
    }

    /**
     * Get cart ID (static)
     *
     * @return string
     */
    private static function getCartIdStatic(): string
    {
        if (is_user_logged_in()) {
            return 'user_' . get_current_user_id();
        }

        if (!isset($_COOKIE['__wpdm_client'])) {
            return 'guest_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        }

        return 'guest_' . sanitize_text_field($_COOKIE['__wpdm_client']);
    }

    /**
     * Increment coupon usage
     *
     * @param string $code
     */
    public static function incrementUsage($code): void
    {
        $service = self::service();
        if ($service) {
            $service->incrementUsage($code);
            return;
        }

        global $wpdb;
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}ahm_coupons SET used = used + 1 WHERE code = %s",
            $code
        ));
    }
}
