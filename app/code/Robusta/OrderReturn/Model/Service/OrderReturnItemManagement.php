<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Service;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;
use Robusta\OrderReturn\Api\Repository\OrderReturnItemRepositoryInterface;
use Robusta\OrderReturn\Model\Enums\ApprovalStatus;
use Robusta\OrderReturn\Model\Enums\RefundStatus;
use Robusta\OrderReturn\Model\OrderReturnItemFactory;

/**
 * Application-level operations on rows in robusta_return_order_items_request. Extend with replace/update when you expose EDIT APIs.
 */
final class OrderReturnItemManagement
{
    public function __construct(
        private readonly OrderReturnSalesItemEligibility $orderReturnSalesItemEligibility,
        private readonly OrderReturnItemFactory $orderReturnItemFactory,
        private readonly OrderReturnItemRepositoryInterface $orderReturnItemRepository
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $submittedReturnItems Same shape as GraphQL "items" (order_item_id, qty, reason, images).
     */
    public function addReturnItems(
        OrderReturnRequestInterface $returnRequest,
        OrderInterface $order,
        array $submittedReturnItems
    ): void {
        $returnRequestId = (int)$returnRequest->getId();
        if ($returnRequestId <= 0) {
            throw new LocalizedException(__('Missing return request ID while adding return items.'));
        }

        $eligibleItemsById = $this->orderReturnSalesItemEligibility->getEligibleSalesOrderItemsByItemId($order);

        foreach ($submittedReturnItems as $itemData) {
            $orderItemId = (int)$itemData['order_item_id'];
            $orderItem = $eligibleItemsById[$orderItemId] ?? null;
            if ($orderItem === null) {
                throw new LocalizedException(
                    __('Order item is not eligible for return (invalid or parent line).')
                );
            }

            $qty = (float)$itemData['qty'];
            $refund = $this->calculateRefundAmountForQuantity($order, $orderItem, $qty);

            $returnItem = $this->orderReturnItemFactory->create();
            $returnItem->setRequestId($returnRequestId);
            $returnItem->setOrderItemId($orderItemId);
            $returnItem->setQty((int)$itemData['qty']);
            $returnItem->setRefundAmount($refund);
            $returnItem->setRefundStatus(RefundStatus::PENDING);
            $returnItem->setApprovalStatus(ApprovalStatus::PENDING);

            $lineReason = $itemData['reason'] ?? null;
            if (is_string($lineReason)) {
                $lineReason = trim($lineReason);
                if ($lineReason !== '') {
                    $returnItem->setReturnReason($lineReason);
                }
            }

            if (!empty($itemData['images']) && is_array($itemData['images'])) {
                $returnItem->setImages(array_values(array_filter($itemData['images'], 'is_string')));
            }

            $this->orderReturnItemRepository->save($returnItem);
        }
    }

    private function calculateRefundAmountForQuantity(
        OrderInterface $order,
        OrderItemInterface $orderItem,
        float $returnQuantity
    ): float {
        $pricedItem = $this->resolveSalesOrderItemUsedForPricing($order, $orderItem);

        $unitPrice = (float)$pricedItem->getPrice();
        if ($unitPrice <= 0.00001) {
            $unitPrice = (float)$pricedItem->getBasePrice();
        }
        if ($unitPrice <= 0.00001) {
            $ordered = (float)$pricedItem->getQtyOrdered();
            if ($ordered > 0.00001) {
                $unitPrice = (float)$pricedItem->getRowTotal() / $ordered;
            }
        }
        if ($unitPrice <= 0.00001) {
            $ordered = (float)$pricedItem->getQtyOrdered();
            if ($ordered > 0.00001) {
                $unitPrice = (float)$pricedItem->getBaseRowTotal() / $ordered;
            }
        }

        return round($unitPrice * $returnQuantity, 4);
    }

    /**
     * Configurable (etc.) children often have zero price; parent row holds the amount.
     */
    private function resolveSalesOrderItemUsedForPricing(
        OrderInterface $order,
        OrderItemInterface $returnSalesOrderItem
    ): OrderItemInterface {
        $parent = $returnSalesOrderItem->getParentItem();
        if ($parent === null && $returnSalesOrderItem->getParentItemId()) {
            $parentId = (int)$returnSalesOrderItem->getParentItemId();
            foreach ($order->getItems() ?? [] as $candidate) {
                if ((int)$candidate->getItemId() === $parentId) {
                    $parent = $candidate;
                    break;
                }
            }
        }

        if ($parent
            && (float)$returnSalesOrderItem->getPrice() < 0.00001
            && (float)$returnSalesOrderItem->getBasePrice() < 0.00001
        ) {
            return $parent;
        }

        return $returnSalesOrderItem;
    }
}
