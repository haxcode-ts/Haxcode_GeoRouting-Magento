<?php
/**
 * Haxcode GeoRouting - Hreflang Block
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Hreflang extends Template
{
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * Constructor
     *
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param array $data
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Check if hreflang is enabled
     *
     * @return bool
     */
    public function isEnabled()
    {
        return $this->scopeConfig->isSetFlag(
            'georouting/general/enable_hreflang',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get hreflang tags
     *
     * @return array
     */
    public function getHreflangTags()
    {
        if (!$this->isEnabled()) {
            return [];
        }

        $tags = [];
        $currentUrl = $this->getCurrentUrl();

        try {
            $stores = $this->storeManager->getStores();

            foreach ($stores as $store) {
                $storeCode = $store->getCode();
                $locale = $this->scopeConfig->getValue(
                    'general/locale/code',
                    ScopeInterface::SCOPE_STORE,
                    $store->getId()
                );

                // Map store code to hreflang
                $hreflang = $this->getHreflangCode($storeCode, $locale);

                // Build store URL for current page
                $storeUrl = $this->buildStoreUrl($store, $currentUrl);

                $tags[] = [
                    'hreflang' => $hreflang,
                    'href' => $storeUrl
                ];
            }

            // Add x-default for default store
            $defaultStore = $this->storeManager->getDefaultStoreView();
            if ($defaultStore) {
                $defaultUrl = $this->buildStoreUrl($defaultStore, $currentUrl);
                $tags[] = [
                    'hreflang' => 'x-default',
                    'href' => $defaultUrl
                ];
            }
        } catch (\Exception $e) {
            $this->_logger->error('GeoRouting Hreflang: ' . $e->getMessage());
        }

        return $tags;
    }

    /**
     * Get hreflang code from store code and locale
     *
     * @param string $storeCode
     * @param string $locale
     * @return string
     */
    private function getHreflangCode($storeCode, $locale)
    {
        // Map common store codes to hreflang codes
        $mapping = [
            'ca' => 'en-CA',
            'default' => 'en-US',
            'us' => 'en-US'
        ];

        if (isset($mapping[$storeCode])) {
            return $mapping[$storeCode];
        }

        // Use locale as fallback, convert format (en_US -> en-US)
        return str_replace('_', '-', $locale);
    }

    /**
     * Build store URL for current page
     *
     * @param \Magento\Store\Api\Data\StoreInterface $store
     * @param string $currentUrl
     * @return string
     */
    private function buildStoreUrl($store, $currentUrl)
    {
        try {
            $currentStore = $this->storeManager->getStore();
            $currentPath = parse_url($currentUrl, PHP_URL_PATH);
            $currentQuery = parse_url($currentUrl, PHP_URL_QUERY);

            // Remove current store code from path
            $currentStoreCode = $currentStore->getCode();
            if (strpos($currentPath, '/' . $currentStoreCode . '/') === 0) {
                $currentPath = substr($currentPath, strlen('/' . $currentStoreCode));
            }

            // Build target URL
            $baseUrl = $store->getBaseUrl();
            $targetUrl = rtrim($baseUrl, '/');

            // Add store code if not default
            if ($store->getCode() !== 'default') {
                $targetUrl .= '/' . $store->getCode();
            }

            // Add current path
            if (!empty($currentPath) && $currentPath !== '/') {
                $targetUrl .= $currentPath;
            }

            // Add query string
            if (!empty($currentQuery)) {
                $targetUrl .= '?' . $currentQuery;
            }

            return $targetUrl;
        } catch (\Exception $e) {
            return $store->getBaseUrl();
        }
    }

    /**
     * Get current URL
     *
     * @return string
     */
    private function getCurrentUrl()
    {
        return $this->_urlBuilder->getCurrentUrl();
    }

    /**
     * Render hreflang tags as HTML
     *
     * @return string
     */
    public function renderHreflangTags()
    {
        $tags = $this->getHreflangTags();
        $html = '';

        foreach ($tags as $tag) {
            $html .= sprintf(
                '<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
                $this->escapeHtmlAttr($tag['hreflang']),
                $this->escapeUrl($tag['href'])
            );
        }

        return $html;
    }
}
