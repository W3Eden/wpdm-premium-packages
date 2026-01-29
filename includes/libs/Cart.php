<?php
/**
 * Legacy Cart Class
 *
 * Provides backward compatibility bridge to new CartService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Cart\CartService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Cart\CartService;

if (!defined('ABSPATH')) {
    exit;
}

class Cart
{
    /**
     * Cart data (lazy loaded)
     *
     * @var array|null
     */
    private $cart = null;

    /**
     * Constructor
     * Note: Cart data is lazy-loaded to avoid calling WordPress functions
     * before they are available (pluggable.php loads after plugins)
     */
    public function __construct()
    {
        // Don't load cart here - defer to when it's actually needed
    }

    /**
     * Get the new CartService instance
     *
     * @return CartService|null
     */
    public static function service(): ?CartService
    {
        if (class_exists(CartService::class)) {
            return CartService::instance();
        }
        return null;
    }

    /**
     * Get cart data
     *
     * @return array
     */
    public function getCart(): array
    {
        $service = self::service();
        if ($service) {
            return $service->getItems();
        }

        // Lazy load cart data for fallback
        if ($this->cart === null) {
            $this->cart = get_option('__wpdmpp_cart_' . $this->getCartId(), []);
            if (!is_array($this->cart)) {
                $this->cart = [];
            }
        }

        return $this->cart;
    }

    /**
     * Get cart items (alias for getCart)
     *
     * @return array
     */
    public function getItems(): array
    {
        return $this->getCart();
    }

    /**
     * Get cart ID
     *
     * @return string
     */
    private function getCartId(): string
    {
        // Safety check - is_user_logged_in() may not be available during early plugin load
        if (function_exists('is_user_logged_in') && is_user_logged_in()) {
            return 'user_' . get_current_user_id();
        }

        if (!isset($_COOKIE['__wpdm_client'])) {
            return 'guest_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        }

        return 'guest_' . sanitize_text_field($_COOKIE['__wpdm_client']);
    }

    /**
     * Add item to cart
     *
     * @param int   $productId
     * @param array $data
     * @return array
     */
    public function addItem($productId, $data = []): array
    {
        $service = self::service();
        if ($service) {
            return $service->addItem($productId, $data)->toArray();
        }

        // Ensure cart is loaded
        $this->getCart();
        $this->cart[$productId] = $data;
        $this->saveCart();
        return $this->cart;
    }

    /**
     * Remove item from cart
     *
     * @param int $productId
     * @return array
     */
    public function removeItem($productId): array
    {
        $service = self::service();
        if ($service) {
            $service->removeItem($productId);
            return $service->getItems();
        }

        // Ensure cart is loaded
        $this->getCart();
        unset($this->cart[$productId]);
        $this->saveCart();
        return $this->cart;
    }

    /**
     * Clear cart
     */
    public function clear(): void
    {
        $service = self::service();
        if ($service) {
            $service->clearCart();
            return;
        }

        $this->cart = [];
        delete_option('__wpdmpp_cart_' . $this->getCartId());
    }

    /**
     * Check if cart is empty
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        $service = self::service();
        if ($service) {
            return $service->isEmpty();
        }

        return empty($this->getCart());
    }

    /**
     * Get cart total
     *
     * @param bool $withDiscount
     * @param bool $withTax
     * @return float
     */
    public function cartTotal($withDiscount = true, $withTax = false): float
    {
        $service = self::service();
        if ($service) {
            return $service->getTotal($withTax);
        }

        $total = 0;
        $cart = $this->getCart();
        foreach ($cart as $item) {
            $price = (float) ($item['price'] ?? 0);
            $prices = (float) ($item['prices'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 1);
            $total += ($price + $prices) * $quantity;
        }

        if ($withDiscount) {
            $total -= $this->couponDiscount();
        }

        return max(0, $total);
    }

    /**
     * Get coupon discount
     *
     * @return float
     */
    public function couponDiscount(): float
    {
        $service = self::service();
        if ($service) {
            $cart = $service->getCart();
            return $cart ? $cart->getCouponDiscount() : 0;
        }

        $coupon = get_option('__wpdmpp_cart_coupon_' . $this->getCartId(), []);
        return (float) ($coupon['discount'] ?? 0);
    }

    /**
     * Calculate tax
     *
     * @param float  $subtotal
     * @param string $country
     * @param string $state
     * @return float
     */
    public function calculateTax($subtotal, $country = '', $state = ''): float
    {
        $service = self::service();
        if ($service) {
            return $service->calculateTax($country, $state);
        }

        // Basic tax calculation fallback
        $taxRate = (float) get_wpdmpp_option('tax_rate', 0);
        return $subtotal * ($taxRate / 100);
    }

    /**
     * Save cart to storage
     */
    private function saveCart(): void
    {
        update_option('__wpdmpp_cart_' . $this->getCartId(), $this->cart, false);
    }

    /**
     * Get cart items count
     *
     * @return int
     */
    public function getItemCount(): int
    {
        $service = self::service();
        if ($service) {
            return $service->getItemCount();
        }

        return count($this->getCart());
    }
}
