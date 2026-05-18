<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Service;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Image as CatalogImageHelper;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnItemInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;
use Robusta\OrderReturn\Api\Repository\OrderReturnRequestRepositoryInterface;
use Robusta\OrderReturn\Model\OrderReturnItem;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem\CollectionFactory as OrderReturnItemCollectionFactory;

final class OrderReturnWithItemsGraphQlData
{
    public function __construct(
        private readonly OrderReturnRequestRepositoryInterface $orderReturnRequestRepository,
        private readonly OrderReturnItemCollectionFactory $orderReturnItemCollectionFactory,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly CatalogImageHelper $catalogImageHelper,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @return array{return_request: array<string, mixed>}
     */
    public function getByReturnRequestId(int $returnRequestId): array
    {
        if ($returnRequestId <= 0) {
            throw new GraphQlNoSuchEntityException(__('Return request ID is required.'));
        }

        $returnRequest = $this->orderReturnRequestRepository->getById($returnRequestId);

        try {
            $order = $this->orderRepository->get((int)$returnRequest->getOrderId());
        } catch (NoSuchEntityException) {
            throw new GraphQlNoSuchEntityException(__('Order not found.'));
        }

        return [
            'return_request' => $this->buildReturnRequestPayload($returnRequest, $order),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReturnRequestPayload(
        OrderReturnRequestInterface $returnRequest,
        OrderInterface $order
    ): array {
        $returnReason = $returnRequest->getReturnReason();

        return [
            'id' => (int)$returnRequest->getId(),
            'order_id' => (int)$returnRequest->getOrderId(),
            'return_status' => (string)$returnRequest->getReturnStatus(),
            'approval_status' => (string)$returnRequest->getApprovalStatus(),
            'return_reason' => $returnReason !== null && $returnReason !== '' ? (string)$returnReason : null,
            'rejection_reason' => $returnRequest->getRejectionReason(),
            'return_issue_date' => $returnRequest->getReturnIssueDate(),
            'return_completion_date' => $returnRequest->getReturnCompletionDate(),
            'items' => $this->buildItemsPayload((int)$returnRequest->getId(), $order),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildItemsPayload(int $returnRequestId, OrderInterface $order): array
    {
        $orderItemsById = $this->indexOrderItemsById($order);
        $storeId = (int)$order->getStoreId();

        $collection = $this->orderReturnItemCollectionFactory->create();
        $collection->addFieldToFilter(OrderReturnItemInterface::REQUEST_ID, $returnRequestId);
        $collection->setOrder(OrderReturnItemInterface::ID, 'ASC');

        $items = [];
        $lineNumber = 1;

        /** @var OrderReturnItem $returnItem */
        foreach ($collection as $returnItem) {
            $orderItemId = (int)$returnItem->getOrderItemId();
            $salesOrderItem = $orderItemsById[$orderItemId] ?? null;

            $items[] = [
                'line_number' => $lineNumber,
                'id' => (int)$returnItem->getId(),
                'order_item_id' => $orderItemId,
                'sku' => $salesOrderItem ? (string)$salesOrderItem->getSku() : '',
                'product_name' => $salesOrderItem ? (string)$salesOrderItem->getName() : '',
                'qty' => (int)$returnItem->getQty(),
                'qty_ordered' => $salesOrderItem ? (float)$salesOrderItem->getQtyOrdered() : null,
                'return_reason' => $returnItem->getReturnReason(),
                'rejection_reason' => $returnItem->getRejectionReason(),
                'approval_status' => (string)$returnItem->getApprovalStatus(),
                'refund_status' => (string)$returnItem->getRefundStatus(),
                'refund_amount' => $returnItem->getRefundAmount() !== null
                    ? (float)$returnItem->getRefundAmount()
                    : null,
                'item_image' => $this->resolveItemImageUrl($salesOrderItem, $storeId),
                'return_images' => $this->resolveReturnImageUrls($returnItem->getImages(), $storeId),
            ];
            $lineNumber++;
        }

        return $items;
    }

    private function resolveItemImageUrl(?OrderItemInterface $orderItem, int $storeId): ?string
    {
        if ($orderItem === null || !$orderItem->getProductId()) {
            return null;
        }

        try {
            $product = $this->productRepository->getById((int)$orderItem->getProductId(), false, $storeId);
        } catch (NoSuchEntityException) {
            return null;
        }

        $imageFile = (string)$product->getImage();
        if ($imageFile === '' || $imageFile === 'no_selection') {
            return null;
        }

        $url = (string)$this->catalogImageHelper
            ->init($product, 'product_thumbnail_image')
            ->setImageFile($imageFile)
            ->getUrl();

        return $url !== '' ? $url : null;
    }

    /**
     * Customer-uploaded photos for this return line.
     *
     * @param string[] $rawPaths
     * @return string[]
     */
    private function resolveReturnImageUrls(array $rawPaths, int $storeId): array
    {
        $urls = [];
        foreach ($rawPaths as $path) {
            $url = $this->resolveMediaUrl((string)$path, $storeId);
            if ($url !== '') {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    private function resolveMediaUrl(string $raw, int $storeId): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (str_starts_with($raw, '//')) {
            return '';
        }
        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }

        $base = rtrim((string)$this->storeManager->getStore($storeId)->getBaseUrl(UrlInterface::URL_TYPE_MEDIA), '/');

        return $base . '/' . ltrim($raw, '/');
    }

    /**
     * @return array<int, OrderItemInterface>
     */
    private function indexOrderItemsById(OrderInterface $order): array
    {
        $map = [];
        foreach ($order->getItems() ?? [] as $item) {
            if ($item->getItemId()) {
                $map[(int)$item->getItemId()] = $item;
            }
        }

        return $map;
    }
}
