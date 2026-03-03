<?php
/**
 * Haxcode GeoRouting - Geo Redirect Observer
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Observer;

use Haxcode\GeoRouting\Api\GeoDetectionInterface;
use Haxcode\GeoRouting\Api\StoreRoutingInterface;
use Haxcode\GeoRouting\Api\ProductAvailabilityInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

class GeoRedirectObserver implements ObserverInterface
{
    /**
     * @var GeoDetectionInterface
     */
    private $geoDetection;

    /**
     * @var StoreRoutingInterface
     */
    private $storeRouting;

    /**
     * @var ProductAvailabilityInterface
     */
    private $productAvailability;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param GeoDetectionInterface $geoDetection
     * @param StoreRoutingInterface $storeRouting
     * @param ProductAvailabilityInterface $productAvailability
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface $logger
     */
    public function __construct(
        GeoDetectionInterface $geoDetection,
        StoreRoutingInterface $storeRouting,
        ProductAvailabilityInterface $productAvailability,
        ScopeConfigInterface $scopeConfig,
        LoggerInterface $logger
    ) {
        $this->geoDetection = $geoDetection;
        $this->storeRouting = $storeRouting;
        $this->productAvailability = $productAvailability;
        $this->scopeConfig = $scopeConfig;
        $this->logger = $logger;
    }

    /**
     * Execute geo-based redirect logic
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        try {
            // Check if geo routing should be performed
            if (!$this->storeRouting->shouldPerformGeoRouting()) {
                return;
            }

            // Get visitor's country
            $countryCode = $this->geoDetection->getCountryCode();

            if (empty($countryCode)) {
                $this->logger->warning('GeoRouting: Unable to detect country code');
                return;
            }

            // Get target store based on country
            $targetStoreCode = $this->storeRouting->getTargetStoreCode($countryCode);

            if (empty($targetStoreCode)) {
                $this->logger->warning('GeoRouting: No target store found for country - ' . $countryCode);
                return;
            }

            // Check if product availability check is enabled
            $checkProductAvailability = $this->scopeConfig->isSetFlag(
                'georouting/general/check_product_availability',
                ScopeInterface::SCOPE_STORE
            );

            // If on product page and availability check is enabled
            if ($checkProductAvailability && $this->productAvailability->isProductPage()) {
                $productId = $this->productAvailability->getCurrentProductId();

                if ($productId) {
                    // Check if product is available in target store
                    $isAvailable = $this->productAvailability->isProductAvailableInStore(
                        $productId,
                        $targetStoreCode
                    );

                    if (!$isAvailable) {
                        // Product not available in target store
                        // Don't perform redirect - let JavaScript handle the popup
                        $this->logger->info(sprintf(
                            'GeoRouting: Product %d not available in target store %s, skipping redirect',
                            $productId,
                            $targetStoreCode
                        ));
                        return;
                    }
                }
            }

            // Perform redirect
            $this->storeRouting->performRedirect($targetStoreCode);
        } catch (\Exception $e) {
            $this->logger->error('GeoRouting: Error in observer - ' . $e->getMessage());
        }
    }
}
