<?php
/**
 * Haxcode GeoRouting - Geo Detection Service
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Service;

use Haxcode\GeoRouting\Api\GeoDetectionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\HTTP\Header;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

class GeoDetection implements GeoDetectionInterface
{
    /**
     * Known search engine bot user agents
     */
    private const BOT_USER_AGENTS = [
        'Googlebot',
        'Bingbot',
        'Slurp',
        'DuckDuckBot',
        'Baiduspider',
        'YandexBot',
        'Sogou',
        'Exabot',
        'facebot',
        'ia_archiver',
        'AhrefsBot',
        'SemrushBot',
        'MJ12bot',
        'DotBot',
        'Pinterestbot',
        'PetalBot'
    ];

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var RemoteAddress
     */
    private $remoteAddress;

    /**
     * @var Header
     */
    private $httpHeader;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param RemoteAddress $remoteAddress
     * @param Header $httpHeader
     * @param LoggerInterface $logger
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        RemoteAddress $remoteAddress,
        Header $httpHeader,
        LoggerInterface $logger
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->remoteAddress = $remoteAddress;
        $this->httpHeader = $httpHeader;
        $this->logger = $logger;
    }

    /**
     * @inheritDoc
     */
    public function getCountryCode(): ?string
    {
        $service = $this->scopeConfig->getValue(
            'georouting/geoip/service',
            ScopeInterface::SCOPE_STORE
        );

        try {
            $countryCode = null;

            switch ($service) {
                case 'cloudflare':
                    $countryCode = $this->getCountryFromCloudflare();
                    break;
                case 'server_variable':
                    $countryCode = $this->getCountryFromServerVariable();
                    break;
                default:
                    $countryCode = $this->getCountryFromCloudflare();
            }

            // If detection failed, use fallback
            if (empty($countryCode)) {
                $countryCode = $this->scopeConfig->getValue(
                    'georouting/geoip/fallback_country',
                    ScopeInterface::SCOPE_STORE
                );
                $this->logger->info('GeoRouting: Using fallback country ' . $countryCode);
            }

            return strtoupper($countryCode);
        } catch (\Exception $e) {
            $this->logger->error('GeoRouting: Error detecting country - ' . $e->getMessage());
            return $this->scopeConfig->getValue(
                'georouting/geoip/fallback_country',
                ScopeInterface::SCOPE_STORE
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function isBot(): bool
    {
        $userAgent = $this->httpHeader->getHttpUserAgent();

        if (empty($userAgent)) {
            return false;
        }

        foreach (self::BOT_USER_AGENTS as $botAgent) {
            if (stripos($userAgent, $botAgent) !== false) {
                $this->logger->info('GeoRouting: Bot detected - ' . $botAgent);
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function getIpAddress(): string
    {
        return $this->remoteAddress->getRemoteAddress();
    }

    /**
     * Get country code from Cloudflare header
     *
     * @return string|null
     */
    private function getCountryFromCloudflare(): ?string
    {
        $headerName = $this->scopeConfig->getValue(
            'georouting/geoip/cloudflare_header',
            ScopeInterface::SCOPE_STORE
        );

        if (isset($_SERVER[$headerName])) {
            $countryCode = $_SERVER[$headerName];
            $this->logger->info('GeoRouting: Cloudflare detected country - ' . $countryCode);
            return $countryCode;
        }

        return null;
    }

    /**
     * Get country code from server variable
     *
     * @return string|null
     */
    private function getCountryFromServerVariable(): ?string
    {
        // Check common server variables set by various CDNs/proxies
        $headers = [
            'HTTP_CF_IPCOUNTRY',      // Cloudflare
            'HTTP_X_COUNTRY_CODE',    // Generic
            'GEOIP_COUNTRY_CODE',     // mod_geoip
            'HTTP_X_GEOIP_COUNTRY'    // Custom
        ];

        foreach ($headers as $header) {
            if (isset($_SERVER[$header]) && !empty($_SERVER[$header])) {
                $countryCode = $_SERVER[$header];
                $this->logger->info("GeoRouting: Detected country from {$header} - " . $countryCode);
                return $countryCode;
            }
        }

        return null;
    }
}
