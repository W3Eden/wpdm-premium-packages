<?php
/**
 * Legacy License Manager Class
 *
 * Provides backward compatibility bridge to new LicenseService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\License\LicenseService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\License\LicenseService;

if (!defined('ABSPATH')) {
    exit;
}

class LicenseManager
{
    /**
     * Get the new LicenseService instance
     *
     * @return LicenseService|null
     */
    public static function service(): ?LicenseService
    {
        if (class_exists(LicenseService::class)) {
            return LicenseService::getInstance();
        }
        return null;
    }

    /**
     * Validate license for domain
     *
     * @param string $licenseKey
     * @param string $domain
     * @param bool   $register
     * @return array
     */
    public static function validateLicense($licenseKey, $domain, $register = true): array
    {
        $service = self::service();
        if ($service) {
            return $service->validateLicense($licenseKey, $domain, $register);
        }

        return ['status' => 'INVALID', 'message' => 'License service not available'];
    }

    /**
     * Get or create license for order
     *
     * @param string $orderId
     * @param int    $productId
     * @param int    $domainLimit
     * @return array
     */
    public static function getOrCreateLicense($orderId, $productId, $domainLimit = 1): array
    {
        $service = self::service();
        if ($service) {
            return $service->getOrCreateLicense($orderId, $productId, $domainLimit);
        }

        return ['success' => false, 'license' => null];
    }

    /**
     * Find license by license number
     *
     * @param string $licenseNo
     * @return object|null
     */
    public static function findByLicenseNo($licenseNo)
    {
        $service = self::service();
        if ($service) {
            return $service->findByLicenseNo($licenseNo);
        }

        return null;
    }

    /**
     * Get licenses for order
     *
     * @param string $orderId
     * @return array
     */
    public static function getLicensesForOrder($orderId): array
    {
        $service = self::service();
        if ($service) {
            return $service->getLicensesForOrder($orderId);
        }

        return [];
    }

    /**
     * Generate unique license key
     *
     * @return string
     */
    public static function generateLicenseKey(): string
    {
        $service = self::service();
        if ($service) {
            return $service->generateLicenseKey();
        }

        // Fallback generation
        $segments = [];
        for ($i = 0; $i < 4; $i++) {
            $segments[] = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 5));
        }
        return implode('-', $segments);
    }
}
