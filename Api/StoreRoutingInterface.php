<?php
/**
 * Haxcode GeoRouting - Store Routing Interface
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Api;

interface StoreRoutingInterface
{
    /**
     * Get target store code based on country
     *
     * @param string $countryCode
     * @return string|null
     */
    public function getTargetStoreCode(string $countryCode): ?string;

    /**
     * Check if geo routing should be performed
     *
     * @return bool
     */
    public function shouldPerformGeoRouting(): bool;

    /**
     * Check if currently in checkout process
     *
     * @return bool
     */
    public function isInCheckoutProcess(): bool;

    /**
     * Build redirect URL for target store while preserving current path
     *
     * @param string $targetStoreCode
     * @return string|null
     */
    public function buildRedirectUrl(string $targetStoreCode): ?string;

    /**
     * Perform redirect to target store
     *
     * @param string $targetStoreCode
     * @return void
     */
    public function performRedirect(string $targetStoreCode): void;
}
