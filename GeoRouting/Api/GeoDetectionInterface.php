<?php
/**
 * Haxcode GeoRouting - Geo Detection Interface
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Api;

interface GeoDetectionInterface
{
    /**
     * Get country code from visitor's IP
     *
     * @return string|null Country code (e.g., 'US', 'CA') or null if detection fails
     */
    public function getCountryCode(): ?string;

    /**
     * Check if current request is from a search engine bot
     *
     * @return bool
     */
    public function isBot(): bool;

    /**
     * Get visitor's IP address
     *
     * @return string
     */
    public function getIpAddress(): string;
}
