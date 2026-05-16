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
use Robusta\OrderReturn\Model\Enums\ApprovalStatus;
use Robusta\OrderReturn\Model\OrderReturnItem;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem\CollectionFactory as ReturnItemCollectionFactory;
use Robusta\OrderReturn\Model\Service\OrderReturnApprovalService;

class View extends Template
{
    private ?OrderReturnRequestInterface $returnRequest = null;

    private ?\Magento\Sales\Api\Data\OrderInterface $order = null;

    /** @var array<int, OrderItemInterface>|null */
    private ?array $orderItemsById = null;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $returnItemRows = null;

    private ?float $totalRefundFromItems = null;

    private ?float $totalAcceptedRefundFromItems = null;

    public function __construct(
        Context $context,
        private readonly OrderReturnRequestRepositoryInterface $returnRequestRepository,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly ReturnItemCollectionFactory $returnItemCollectionFactory,
        private readonly OrderReturnApprovalService $orderReturnApprovalService,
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
        $rows = [];
        $totalRefund = 0.0;
        $totalAcceptedRefund = 0.0;

        foreach ($this->loadReturnItemsForCurrentRequest() as $returnLine) {
            $refundAmount = $this->parseRefundAmount($returnLine->getRefundAmount());
            if ($refundAmount !== null) {
                $totalRefund += $refundAmount;
                if ((string)$returnLine->getApprovalStatus() === ApprovalStatus::APPROVED) {
                    $totalAcceptedRefund += $refundAmount;
                }
            }
            $rows[] = $this->buildReturnItemRow($order, $returnLine, $refundAmount);
        }

        $this->returnItemRows = $rows;
        $this->totalRefundFromItems = $totalRefund;
        $this->totalAcceptedRefundFromItems = $totalAcceptedRefund;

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

    /**
     * Sum of refund_amount for return items with approval status approved.
     */
    public function getTotalAcceptedRefundFromItems(): float
    {
        if ($this->totalAcceptedRefundFromItems === null) {
            $this->getReturnItemRows();
        }

        return $this->totalAcceptedRefundFromItems ?? 0.0;
    }

    public function getTotalAcceptedRefundFromItemsFormatted(): string
    {
        return $this->formatBaseAmount($this->getOrder(), $this->getTotalAcceptedRefundFromItems());
    }

    public function getApproveItemConfirmMessage(): string
    {
        return (string)__('Are you sure you want to approve this return item?');
    }

    public function getReturnRequestApprovalLabel(): string
    {
        return $this->getApprovalStatusLabel((string)$this->getReturnRequest()->getApprovalStatus());
    }

    public function getReturnRequestRejectionReason(): string
    {
        return (string)($this->getReturnRequest()->getRejectionReason() ?? '');
    }

    public function getApproveItemUrl(int $returnItemId): string
    {
        return $this->getUrl('orderreturn/returnrequest/approveItem', [
            'id' => $this->getReturnRequestId(),
            'item_id' => $returnItemId,
        ]);
    }

    public function getRejectItemUrl(): string
    {
        return $this->getUrl('orderreturn/returnrequest/rejectItem', [
            'id' => $this->getReturnRequestId(),
        ]);
    }

    /**
     * @return \Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem\Collection
     */
    private function loadReturnItemsForCurrentRequest()
    {
        $collection = $this->returnItemCollectionFactory->create();
        $collection->addFieldToFilter('order_return_request_id', (int)$this->getReturnRequest()->getId());

        return $collection;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReturnItemRow(
        \Magento\Sales\Api\Data\OrderInterface $order,
        OrderReturnItem $returnLine,
        ?float $refundAmount
    ): array {
        $orderItem = $this->getOrderItemById($order, (int)$returnLine->getOrderItemId());
        $approvalStatus = (string)$returnLine->getApprovalStatus();

        return [
            'return_line_id' => (int)$returnLine->getId(),
            'product_name' => $orderItem ? (string)$orderItem->getName() : '—',
            'sku' => $orderItem ? (string)$orderItem->getSku() : '—',
            'qty_ordered' => $orderItem ? (float)$orderItem->getQtyOrdered() : null,
            'return_qty' => (float)$returnLine->getQty(),
            'refund_amount_formatted' => $refundAmount !== null
                ? $this->formatBaseAmount($order, $refundAmount)
                : '—',
            'return_reason' => (string)($returnLine->getReturnReason() ?? ''),
            'image_urls' => $this->resolveReturnImageUrls($returnLine, (int)$order->getStoreId()),
            'refund_status' => (string)$returnLine->getRefundStatus(),
            'item_approval_status' => $approvalStatus,
            'item_approval_label' => $this->getApprovalStatusLabel($approvalStatus),
            'item_rejection_reason' => (string)($returnLine->getRejectionReason() ?? ''),
            'can_be_approved' => $this->orderReturnApprovalService->canBeApproved(
                (int)$returnLine->getId(),
                (int)$this->getReturnRequest()->getId()
            ),
        ];
    }

    private function parseRefundAmount(mixed $rawRefund): ?float
    {
        if ($rawRefund === null || $rawRefund === '') {
            return null;
        }

        return (float)$rawRefund;
    }

    /**
     * @return string[]
     */
    private function resolveReturnImageUrls(OrderReturnItem $returnLine, int $storeId): array
    {
        $urls = [];
        foreach ($returnLine->getImages() as $path) {
            $url = $this->buildReturnImageUrl((string)$path, $storeId);
            if ($url !== '') {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    private function getApprovalStatusLabel(string $status): string
    {
        return (string)(ApprovalStatus::getOptions()[$status] ?? $status);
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
