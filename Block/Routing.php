<?php
/**
 * Haxcode GeoRouting - Routing Block
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Haxcode\GeoRouting\Helper\Data as GeoRoutingHelper;
use Magento\Framework\Serialize\Serializer\Json;

class Routing extends Template
{
    /**
     * @var GeoRoutingHelper
     */
    private $geoRoutingHelper;

    /**
     * @var Json
     */
    private $json;

    /**
     * Constructor
     *
     * @param Context $context
     * @param GeoRoutingHelper $geoRoutingHelper
     * @param Json $json
     * @param array $data
     */
    public function __construct(
        Context $context,
        GeoRoutingHelper $geoRoutingHelper,
        Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->geoRoutingHelper = $geoRoutingHelper;
        $this->json = $json;
    }

    /**
     * Check if module is enabled
     *
     * @return bool
     */
    public function isEnabled()
    {
        return $this->geoRoutingHelper->isEnabled();
    }

    /**
     * Get routing configuration as JSON
     *
     * @return string
     */
    public function getRoutingConfigJson()
    {
        $config = [
            'enabled' => $this->geoRoutingHelper->isEnabled(),
            'checkProductAvailability' => $this->geoRoutingHelper->isProductAvailabilityCheckEnabled(),
            'currentStoreCode' => $this->geoRoutingHelper->getCurrentStoreCode(),
            'canadaStoreCode' => $this->geoRoutingHelper->getCanadaStoreCode(),
            'defaultStoreCode' => $this->geoRoutingHelper->getDefaultStoreCode(),
            'detectedCountry' => $this->geoRoutingHelper->getDetectedCountry(),
            'hasManualPreference' => $this->geoRoutingHelper->hasManualPreference(),
            'stores' => $this->geoRoutingHelper->getAllStoresInfo(),
            'productAvailability' => $this->geoRoutingHelper->getCurrentProductAvailability()
        ];

        return $this->json->serialize($config);
    }

    /**
     * Get store switch URL
     *
     * @return string
     */
    public function getStoreSwitchUrl()
    {
        return $this->getUrl('georouting/store/switchstore');
    }
}
