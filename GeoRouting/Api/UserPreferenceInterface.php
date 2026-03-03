<?php
/**
 * Haxcode GeoRouting - User Preference Interface
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Api;

interface UserPreferenceInterface
{
    const COOKIE_NAME = 'georouting_preference';

    /**
     * Check if user has manually selected a store
     *
     * @return bool
     */
    public function hasManualPreference(): bool;

    /**
     * Get user's preferred store code
     *
     * @return string|null
     */
    public function getPreferredStore(): ?string;

    /**
     * Save user's store preference
     *
     * @param string $storeCode
     * @return void
     */
    public function savePreference(string $storeCode): void;

    /**
     * Clear user's store preference
     *
     * @return void
     */
    public function clearPreference(): void;
}
