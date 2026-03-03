<?php
/**
 * Haxcode GeoRouting - Data Helper
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Haxcode\GeoRouting\Api\GeoDetectionInterface;
use Haxcode\GeoRouting\Api\UserPreferenceInterface;
use Haxcode\GeoRouting\Api\ProductAvailabilityInterface;

class Data extends AbstractHelper
{
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var GeoDetectionInterface
     */
    private $geoDetection;

    /**
     * @var UserPreferenceInterface
     */
    private $userPreference;

    /**
     * @var ProductAvailabilityInterface
     */
    private $productAvailability;

    /**
     * Constructor
     *
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param GeoDetectionInterface $geoDetection
     * @param UserPreferenceInterface $userPreference
     * @param ProductAvailabilityInterface $productAvailability
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        GeoDetectionInterface $geoDetection,
        UserPreferenceInterface $userPreference,
        ProductAvailabilityInterface $productAvailability
    ) {
        parent::__construct($context);
        $this->storeManager = $storeManager;
        $this->geoDetection = $geoDetection;
        $this->userPreference = $userPreference;
        $this->productAvailability = $productAvailability;
    }

    /**
     * Check if module is enabled
     *
     * @return bool
     */
    public function isEnabled()
    {
        return $this->scopeConfig->isSetFlag(
            'georouting/general/enabled',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get Canada store code
     *
     * @return string
     */
    public function getCanadaStoreCode()
    {
        return $this->scopeConfig->getValue(
            'georouting/general/canada_store_code',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get default store code
     *
     * @return string
     */
    public function getDefaultStoreCode()
    {
        return $this->scopeConfig->getValue(
            'georouting/general/default_store_code',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Check if product availability check is enabled
     *
     * @return bool
     */
    public function isProductAvailabilityCheckEnabled()
    {
        return $this->scopeConfig->isSetFlag(
            'georouting/general/check_product_availability',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get all stores information
     *
     * @return array
     */
    public function getAllStoresInfo()
    {
        $stores = [];
        foreach ($this->storeManager->getStores() as $store) {
            $stores[] = [
                'code' => $store->getCode(),
                'name' => $store->getName(),
                'url' => $store->getBaseUrl()
            ];
        }
        return $stores;
    }

    /**
     * Get current store code
     *
     * @return string
     */
    public function getCurrentStoreCode()
    {
        return $this->storeManager->getStore()->getCode();
    }

    /**
     * Get detected country code
     *
     * @return string|null
     */
    public function getDetectedCountry()
    {
        return $this->geoDetection->getCountryCode();
    }

    /**
     * Check if user has manual preference
     *
     * @return bool
     */
    public function hasManualPreference()
    {
        return $this->userPreference->hasManualPreference();
    }

    /**
     * Get current product availability in stores
     *
     * @return array
     */
    public function getCurrentProductAvailability()
    {
        if (!$this->productAvailability->isProductPage()) {
            return [];
        }

        $productId = $this->productAvailability->getCurrentProductId();
        if (!$productId) {
            return [];
        }

        return $this->productAvailability->getAvailableStores($productId);
    }
}
