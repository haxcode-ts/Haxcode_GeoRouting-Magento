<?php
/**
 * Haxcode GeoRouting - Store Routing Service
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Service;

use Haxcode\GeoRouting\Api\StoreRoutingInterface;
use Haxcode\GeoRouting\Api\UserPreferenceInterface;
use Haxcode\GeoRouting\Api\GeoDetectionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Response\Http;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\RequestInterface;
use Psr\Log\LoggerInterface;

class StoreRouting implements StoreRoutingInterface
{
    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var UserPreferenceInterface
     */
    private $userPreference;

    /**
     * @var GeoDetectionInterface
     */
    private $geoDetection;

    /**
     * @var UrlInterface
     */
    private $url;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var Http
     */
    private $response;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param UserPreferenceInterface $userPreference
     * @param GeoDetectionInterface $geoDetection
     * @param UrlInterface $url
     * @param RequestInterface $request
     * @param Http $response
     * @param LoggerInterface $logger
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        UserPreferenceInterface $userPreference,
        GeoDetectionInterface $geoDetection,
        UrlInterface $url,
        RequestInterface $request,
        Http $response,
        LoggerInterface $logger
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->userPreference = $userPreference;
        $this->geoDetection = $geoDetection;
        $this->url = $url;
        $this->request = $request;
        $this->response = $response;
        $this->logger = $logger;
    }

    /**
     * @inheritDoc
     */
    public function getTargetStoreCode(string $countryCode): ?string
    {
        // Canada gets CAD store
        if ($countryCode === 'CA') {
            $storeCode = $this->scopeConfig->getValue(
                'georouting/general/canada_store_code',
                ScopeInterface::SCOPE_STORE
            );
            $this->logger->info('GeoRouting: Canada detected, target store - ' . $storeCode);
            return $storeCode;
        }

        // All other countries get default USD store
        $storeCode = $this->scopeConfig->getValue(
            'georouting/general/default_store_code',
            ScopeInterface::SCOPE_STORE
        );
        $this->logger->info('GeoRouting: Non-Canada detected, target store - ' . $storeCode);
        return $storeCode;
    }

    /**
     * @inheritDoc
     */
    public function shouldPerformGeoRouting(): bool
    {
        // Check if module is enabled
        $enabled = $this->scopeConfig->isSetFlag(
            'georouting/general/enabled',
            ScopeInterface::SCOPE_STORE
        );

        if (!$enabled) {
            return false;
        }

        // Check if user has manual preference
        if ($this->userPreference->hasManualPreference()) {
            $this->logger->info('GeoRouting: User has manual preference, skipping geo redirect');
            return false;
        }

        // Check if it's a bot and bot exclusion is enabled
        $excludeBots = $this->scopeConfig->isSetFlag(
            'georouting/general/exclude_bots',
            ScopeInterface::SCOPE_STORE
        );

        if ($excludeBots && $this->geoDetection->isBot()) {
            $this->logger->info('GeoRouting: Bot detected and exclusion enabled, skipping redirect');
            return false;
        }

        // Check if in checkout process and checkout protection is enabled
        $protectCheckout = $this->scopeConfig->isSetFlag(
            'georouting/general/protect_checkout',
            ScopeInterface::SCOPE_STORE
        );

        if ($protectCheckout && $this->isInCheckoutProcess()) {
            $this->logger->info('GeoRouting: In checkout process, skipping redirect');
            return false;
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function isInCheckoutProcess(): bool
    {
        $requestPath = $this->request->getPathInfo();
        $checkoutPaths = [
            '/checkout',
            '/cart',
            '/onepage',
            '/onestepcheckout'
        ];

        foreach ($checkoutPaths as $path) {
            if (strpos($requestPath, $path) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function buildRedirectUrl(string $targetStoreCode): ?string
    {
        try {
            $targetStore = $this->storeManager->getStore($targetStoreCode);
            $currentStore = $this->storeManager->getStore();

            // Don't redirect if already on target store
            if ($currentStore->getCode() === $targetStoreCode) {
                return null;
            }

            // Get current path
            $currentPath = trim($this->request->getPathInfo(), '/');

            // Remove current store code from path if present
            $currentStoreCode = $currentStore->getCode();
            if (strpos($currentPath, $currentStoreCode . '/') === 0) {
                $currentPath = substr($currentPath, strlen($currentStoreCode) + 1);
            }

            // Build target URL
            $baseUrl = $targetStore->getBaseUrl(UrlInterface::URL_TYPE_WEB);
            $redirectUrl = rtrim($baseUrl, '/');

            // Add store code to URL if not default store
            if ($targetStoreCode !== 'default') {
                $redirectUrl .= '/' . $targetStoreCode;
            }

            // Add current path
            if (!empty($currentPath)) {
                $redirectUrl .= '/' . $currentPath;
            }

            // Add query string
            $queryString = $this->request->getServer('QUERY_STRING');
            if (!empty($queryString)) {
                $redirectUrl .= '?' . $queryString;
            }

            $this->logger->info('GeoRouting: Built redirect URL - ' . $redirectUrl);
            return $redirectUrl;
        } catch (\Exception $e) {
            $this->logger->error('GeoRouting: Error building redirect URL - ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @inheritDoc
     */
    public function performRedirect(string $targetStoreCode): void
    {
        $redirectUrl = $this->buildRedirectUrl($targetStoreCode);

        if ($redirectUrl) {
            $this->logger->info('GeoRouting: Performing redirect to - ' . $redirectUrl);
            $this->response->setRedirect($redirectUrl, 302);
            $this->response->sendResponse();
            exit;
        }
    }
}
