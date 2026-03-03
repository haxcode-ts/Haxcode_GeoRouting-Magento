<?php
/**
 * Haxcode GeoRouting - Product Availability Interface
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Api;

interface ProductAvailabilityInterface
{
    /**
     * Check if product is available in target store
     *
     * @param int $productId
     * @param string $storeCode
     * @return bool
     */
    public function isProductAvailableInStore(int $productId, string $storeCode): bool;

    /**
     * Get current product ID from request
     *
     * @return int|null
     */
    public function getCurrentProductId(): ?int;

    /**
     * Check if current page is a product page
     *
     * @return bool
     */
    public function isProductPage(): bool;

    /**
     * Get stores where product is available
     *
     * @param int $productId
     * @return array Array of store codes
     */
    public function getAvailableStores(int $productId): array;
}
