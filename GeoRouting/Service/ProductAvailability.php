<?php
/**
 * Haxcode GeoRouting - Product Availability Service
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Service;

use Haxcode\GeoRouting\Api\ProductAvailabilityInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

class ProductAvailability implements ProductAvailabilityInterface
{
    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param ProductRepositoryInterface $productRepository
     * @param StoreManagerInterface $storeManager
     * @param RequestInterface $request
     * @param LoggerInterface $logger
     */
    public function __construct(
        ProductRepositoryInterface $productRepository,
        StoreManagerInterface $storeManager,
        RequestInterface $request,
        LoggerInterface $logger
    ) {
        $this->productRepository = $productRepository;
        $this->storeManager = $storeManager;
        $this->request = $request;
        $this->logger = $logger;
    }

    /**
     * @inheritDoc
     */
    public function isProductAvailableInStore(int $productId, string $storeCode): bool
    {
        try {
            $store = $this->storeManager->getStore($storeCode);
            $product = $this->productRepository->getById($productId, false, $store->getId());

            // Check if product is enabled and visible
            $isAvailable = $product->getStatus() == \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED
                && $product->getVisibility() != \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE;

            $this->logger->info(sprintf(
                'GeoRouting: Product %d availability in store %s - %s',
                $productId,
                $storeCode,
                $isAvailable ? 'available' : 'not available'
            ));

            return $isAvailable;
        } catch (NoSuchEntityException $e) {
            $this->logger->info(sprintf(
                'GeoRouting: Product %d not found in store %s',
                $productId,
                $storeCode
            ));
            return false;
        } catch (\Exception $e) {
            $this->logger->error('GeoRouting: Error checking product availability - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function getCurrentProductId(): ?int
    {
        $productId = $this->request->getParam('id');

        if ($productId) {
            return (int)$productId;
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function isProductPage(): bool
    {
        $fullActionName = $this->request->getFullActionName();
        return $fullActionName === 'catalog_product_view';
    }

    /**
     * @inheritDoc
     */
    public function getAvailableStores(int $productId): array
    {
        $availableStores = [];

        try {
            $stores = $this->storeManager->getStores();

            foreach ($stores as $store) {
                if ($this->isProductAvailableInStore($productId, $store->getCode())) {
                    $availableStores[] = $store->getCode();
                }
            }

            $this->logger->info(sprintf(
                'GeoRouting: Product %d available in stores - %s',
                $productId,
                implode(', ', $availableStores)
            ));
        } catch (\Exception $e) {
            $this->logger->error('GeoRouting: Error getting available stores - ' . $e->getMessage());
        }

        return $availableStores;
    }
}
