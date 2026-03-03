<?php
/**
 * Haxcode GeoRouting - Store Switch Controller
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Controller\Store;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Haxcode\GeoRouting\Api\UserPreferenceInterface;
use Haxcode\GeoRouting\Api\StoreRoutingInterface;

class SwitchStore extends Action implements HttpPostActionInterface
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var UserPreferenceInterface
     */
    private $userPreference;

    /**
     * @var StoreRoutingInterface
     */
    private $storeRouting;

    /**
     * Constructor
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param UserPreferenceInterface $userPreference
     * @param StoreRoutingInterface $storeRouting
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        UserPreferenceInterface $userPreference,
        StoreRoutingInterface $storeRouting
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->userPreference = $userPreference;
        $this->storeRouting = $storeRouting;
    }

    /**
     * Execute store switch
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        try {
            $storeCode = $this->getRequest()->getParam('store_code');

            if (empty($storeCode)) {
                return $result->setData([
                    'success' => false,
                    'message' => __('Store code is required')
                ]);
            }

            // Check if in checkout
            if ($this->storeRouting->isInCheckoutProcess()) {
                return $result->setData([
                    'success' => false,
                    'message' => __('Store switching is not allowed during checkout')
                ]);
            }

            // Save user preference
            $this->userPreference->savePreference($storeCode);

            // Build redirect URL
            $redirectUrl = $this->storeRouting->buildRedirectUrl($storeCode);

            return $result->setData([
                'success' => true,
                'redirect_url' => $redirectUrl
            ]);
        } catch (\Exception $e) {
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
