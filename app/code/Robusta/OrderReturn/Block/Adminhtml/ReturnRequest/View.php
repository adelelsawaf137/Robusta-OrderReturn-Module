<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Block\Adminhtml\ReturnRequest;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\UrlInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;
use Robusta\OrderReturn\Api\Repository\OrderReturnRequestRepositoryInterface;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem\CollectionFactory as ReturnItemCollectionFactory;

class View extends Template
{
    private ?OrderReturnRequestInterface $returnRequest = null;

    private ?\Magento\Sales\Api\Data\OrderInterface $order = null;

    /** @var array<int, OrderItemInterface>|null */
    private ?array $orderItemsById = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $returnItemRows = null;

    private ?float $totalRefundFromItems = null;

    public function __construct(
        Context $context,
        private readonly OrderReturnRequestRepositoryInterface $returnRequestRepository,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly ReturnItemCollectionFactory $returnItemCollectionFactory,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getReturnRequestId(): int
    {
        return (int)$this->getRequest()->getParam('id', 0);
    }

    public function getReturnRequest(): OrderReturnRequestInterface
    {
        if ($this->returnRequest === null) {
            $this->returnRequest = $this->returnRequestRepository->getById($this->getReturnRequestId());
        }
        return $this->returnRequest;
    }

    /**
     * @throws NoSuchEntityException
     */
    public function getOrder(): \Magento\Sales\Api\Data\OrderInterface
    {
        if ($this->order === null) {
            $this->order = $this->orderRepository->get((int)$this->getReturnRequest()->getOrderId());
        }
        return $this->order;
    }

    /**
     * One row per record in robusta_return_order_items_request for this return.
     *
     * @return array<int, array<string, mixed>>
     * @throws NoSuchEntityException
     */
    public function getReturnItemRows(): array
    {
        if ($this->returnItemRows !== null) {
            return $this->returnItemRows;
        }

        $order = $this->getOrder();
        $requestId = (int)$this->getReturnRequest()->getId();

        $collection = $this->returnItemCollectionFactory->create();
        $collection->addFieldToFilter('order_return_request_id', $requestId);

        $rows = [];
        $sum = 0.0;

        foreach ($collection as $returnLine) {
            $orderItemId = (int)$returnLine->getOrderItemId();
            $orderItem = $this->getOrderItemById($order, $orderItemId);

            $rawRefund = $returnLine->getRefundAmount();
            $refundFloat = $rawRefund !== null && $rawRefund !== '' ? (float)$rawRefund : null;
            if ($refundFloat !== null) {
                $sum += $refundFloat;
            }

            $imageUrls = [];
            $rawImages = $returnLine->getImages();
            if (is_array($rawImages)) {
                foreach ($rawImages as $path) {
                    $url = $this->buildReturnImageUrl((string)$path, (int)$order->getStoreId());
                    if ($url !== '') {
                        $imageUrls[] = $url;
                    }
                }
            }

            $rows[] = [
                'return_line_id' => (int)$returnLine->getId(),
                'product_name' => $orderItem ? (string)$orderItem->getName() : '—',
                'sku' => $orderItem ? (string)$orderItem->getSku() : '—',
                'qty_ordered' => $orderItem ? (float)$orderItem->getQtyOrdered() : null,
                'return_qty' => (float)$returnLine->getQty(),
                'refund_amount_formatted' => $refundFloat !== null
                    ? $this->formatBaseAmount($order, $refundFloat)
                    : '—',
                'return_reason' => (string)($returnLine->getReturnReason() ?? ''),
                'image_urls' => $imageUrls,
                'refund_status' => (string)$returnLine->getRefundStatus(),
                'item_approval_status' => (string)$returnLine->getApprovalStatus(),
            ];
        }

        $this->returnItemRows = $rows;
        $this->totalRefundFromItems = $sum;

        return $this->returnItemRows;
    }

    /**
     * Sum of refund_amount for rows in this return (same rows as the table).
     */
    public function getTotalRefundFromItems(): float
    {
        if ($this->totalRefundFromItems === null) {
            $this->getReturnItemRows();
        }
        return $this->totalRefundFromItems ?? 0.0;
    }

    public function getTotalRefundFromItemsFormatted(): string
    {
        return $this->formatBaseAmount($this->getOrder(), $this->getTotalRefundFromItems());
    }

    private function formatBaseAmount(\Magento\Sales\Api\Data\OrderInterface $order, float $amount): string
    {
        return $this->priceCurrency->format(
            $amount,
            false,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            null,
            $order->getBaseCurrencyCode()
        );
    }

    private function getOrderItemById(
        \Magento\Sales\Api\Data\OrderInterface $order,
        int $itemId
    ): ?OrderItemInterface {
        if ($this->orderItemsById === null) {
            $this->orderItemsById = [];
            foreach ($order->getItems() ?? [] as $item) {
                if ($item->getItemId()) {
                    $this->orderItemsById[(int)$item->getItemId()] = $item;
                }
            }
        }

        return $this->orderItemsById[$itemId] ?? null;
    }

    /**
     * Build a browser URL for a return image: absolute http(s) URLs unchanged; otherwise under store media base.
     */
    private function buildReturnImageUrl(string $raw, int $storeId): string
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
}
