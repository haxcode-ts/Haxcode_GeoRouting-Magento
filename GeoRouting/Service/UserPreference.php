<?php
/**
 * Haxcode GeoRouting - User Preference Service
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Service;

use Haxcode\GeoRouting\Api\UserPreferenceInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

class UserPreference implements UserPreferenceInterface
{
    /**
     * @var CookieManagerInterface
     */
    private $cookieManager;

    /**
     * @var CookieMetadataFactory
     */
    private $cookieMetadataFactory;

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
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface $logger
     */
    public function __construct(
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        ScopeConfigInterface $scopeConfig,
        LoggerInterface $logger
    ) {
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->scopeConfig = $scopeConfig;
        $this->logger = $logger;
    }

    /**
     * @inheritDoc
     */
    public function hasManualPreference(): bool
    {
        $preference = $this->cookieManager->getCookie(self::COOKIE_NAME);
        return !empty($preference);
    }

    /**
     * @inheritDoc
     */
    public function getPreferredStore(): ?string
    {
        $preference = $this->cookieManager->getCookie(self::COOKIE_NAME);

        if (!empty($preference)) {
            $this->logger->info('GeoRouting: User has manual preference - ' . $preference);
            return $preference;
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function savePreference(string $storeCode): void
    {
        try {
            $cookieLifetime = $this->scopeConfig->getValue(
                'georouting/general/cookie_lifetime',
                ScopeInterface::SCOPE_STORE
            );

            // Convert days to seconds
            $lifetime = (int)$cookieLifetime * 86400;

            $metadata = $this->cookieMetadataFactory
                ->createPublicCookieMetadata()
                ->setDuration($lifetime)
                ->setPath('/')
                ->setHttpOnly(false)
                ->setSecure(false);

            $this->cookieManager->setPublicCookie(
                self::COOKIE_NAME,
                $storeCode,
                $metadata
            );

            $this->logger->info('GeoRouting: Saved user preference - ' . $storeCode);
        } catch (\Exception $e) {
            $this->logger->error('GeoRouting: Error saving preference - ' . $e->getMessage());
        }
    }

    /**
     * @inheritDoc
     */
    public function clearPreference(): void
    {
        try {
            $metadata = $this->cookieMetadataFactory
                ->createPublicCookieMetadata()
                ->setPath('/');

            $this->cookieManager->deleteCookie(
                self::COOKIE_NAME,
                $metadata
            );

            $this->logger->info('GeoRouting: Cleared user preference');
        } catch (\Exception $e) {
            $this->logger->error('GeoRouting: Error clearing preference - ' . $e->getMessage());
        }
    }
}
