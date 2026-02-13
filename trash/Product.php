<?php
/**
 * Legacy Product Class
 *
 * Provides backward compatibility bridge to new ProductService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Product\ProductService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Product\ProductService;

if (!defined('ABSPATH')) {
    exit;
}

class Product
{
    /**
     * Product ID
     *
     * @var int
     */
    public $ID;

    /**
     * Constructor
     *
     * @param int $productId
     */
    public function __construct($productId = 0)
    {
        $this->ID = $productId;
    }

    /**
     * Get the new ProductService instance
     *
     * @return ProductService|null
     */
    public static function service(): ?ProductService
    {
        if (class_exists(ProductService::class)) {
            return ProductService::getInstance();
        }
        return null;
    }

    /**
     * Check if product is premium (has price)
     *
     * @param int $productId
     * @return bool
     */
    public static function isPremium($productId): bool
    {
        $service = self::service();
        if ($service) {
            return $service->isPremium($productId);
        }

        $price = (float) get_post_meta($productId, '__wpdm_base_price', true);
        return $price > 0;
    }

    /**
     * Get product price
     *
     * @param int    $productId
     * @param string $licenseId
     * @return float
     */
    public static function getPrice($productId, $licenseId = ''): float
    {
        $service = self::service();
        if ($service) {
            return $service->getPrice($productId, $licenseId);
        }

        return (float) get_post_meta($productId, '__wpdm_base_price', true);
    }

    /**
     * Get effective price (considers sale price)
     *
     * @param int    $productId
     * @param string $licenseId
     * @return float
     */
    public static function getEffectivePrice($productId, $licenseId = ''): float
    {
        return self::getPrice($productId, $licenseId);
    }

    /**
     * Check if product has active sale
     *
     * @param int $productId
     * @return bool
     */
    public static function hasActiveSale($productId): bool
    {
        $service = self::service();
        if ($service) {
            return $service->hasActiveSale($productId);
        }

        $salePrice = (float) get_post_meta($productId, '__wpdm_sales_price', true);
        if ($salePrice <= 0) {
            return false;
        }

        $expireDate = (int) get_post_meta($productId, '__wpdm_sales_price_expire', true);
        if ($expireDate > 0 && $expireDate < time()) {
            return false;
        }

        return true;
    }

    /**
     * Get active licenses for product
     *
     * @param int $productId
     * @return array
     */
    public static function getActiveLicenses($productId): array
    {
        $service = self::service();
        if ($service) {
            return $service->getActiveLicenses($productId);
        }

        $licenses = get_post_meta($productId, '__wpdm_license', true);
        if (!is_array($licenses)) {
            return [];
        }

        return array_filter($licenses, function($license) {
            return !empty($license['active']);
        });
    }

    /**
     * Check if user has purchased product
     *
     * @param int $productId
     * @param int $userId
     * @return string|false Order ID if purchased, false otherwise
     */
    public static function hasPurchased($productId, $userId = 0)
    {
        $service = self::service();
        if ($service) {
            return $service->hasPurchased($productId, $userId);
        }

        return false;
    }

    /**
     * Get role discount for product
     *
     * @param int $productId
     * @return float Discount percentage
     */
    public static function getRoleDiscount($productId): float
    {
        $service = self::service();
        if ($service) {
            return $service->getRoleDiscount($productId);
        }

        $user = wp_get_current_user();
        if (!$user->ID) {
            return 0;
        }

        $discounts = get_post_meta($productId, '__wpdm_discount', true);
        if (!is_array($discounts)) {
            return 0;
        }

        foreach ($user->roles as $role) {
            if (isset($discounts[$role]) && $discounts[$role] > 0) {
                return (float) $discounts[$role];
            }
        }

        return 0;
    }

    /**
     * Get license price (instance method)
     *
     * @param string $licenseId
     * @return float
     */
    public function getLicensePrice($licenseId = ''): float
    {
        $service = self::service();
        if ($service) {
            return $service->getLicensePrice($this->ID, $licenseId);
        }

        // Fallback: get from meta
        $licenses = get_post_meta($this->ID, '__wpdm_license', true);
        if (!is_array($licenses) || empty($licenseId)) {
            return (float) get_post_meta($this->ID, '__wpdm_base_price', true);
        }

        if (isset($licenses[$licenseId]['price'])) {
            return (float) $licenses[$licenseId]['price'];
        }

        return (float) get_post_meta($this->ID, '__wpdm_base_price', true);
    }

    /**
     * Get product base price (instance method)
     *
     * @return float
     */
    public function getBasePrice(): float
    {
        return (float) get_post_meta($this->ID, '__wpdm_base_price', true);
    }

    /**
     * Get product sale price (instance method)
     *
     * @return float
     */
    public function getSalePrice(): float
    {
        return (float) get_post_meta($this->ID, '__wpdm_sales_price', true);
    }

    /**
     * Check if product is premium (instance method)
     *
     * @return bool
     */
    public function isPremiumProduct(): bool
    {
        return self::isPremium($this->ID);
    }

    /**
     * Get effective price (instance method)
     *
     * @param string $licenseId
     * @return float
     */
    public function getEffectivePriceForLicense($licenseId = ''): float
    {
        return self::getEffectivePrice($this->ID, $licenseId);
    }
}
