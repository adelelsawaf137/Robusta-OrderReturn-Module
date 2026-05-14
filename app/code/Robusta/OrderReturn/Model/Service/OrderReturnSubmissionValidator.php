<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Service;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest\CollectionFactory as OrderReturnRequestCollectionFactory;

/**
 * Validates an order return submission payload and returns the loaded order.
 */
final class OrderReturnSubmissionValidator
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly OrderReturnRequestCollectionFactory $orderReturnRequestCollectionFactory,
        private readonly OrderReturnSalesItemEligibility $orderReturnSalesItemEligibility
    ) {
    }

    /**
     * @param array{order_id?: int|string, items?: array<int, array<string, mixed>>} $data
     */
    public function validate(array $data): OrderInterface
    {
        if (empty($data['order_id'])) {
            throw new LocalizedException(__('Order ID is required'));
        }
        if (empty($data['items']) || !is_array($data['items'])) {
            throw new LocalizedException(__('Return items are required'));
        }

        $order = $this->orderRepository->get((int)$data['order_id']);
        if (!(int)$order->getEntityId()) {
            throw new LocalizedException(__('Order not found'));
        }

        $this->assertOrderHasNoExistingReturnRequest((int)$order->getEntityId());
        $this->validateSubmittedReturnItems($order, $data['items']);

        return $order;
    }

    private function assertOrderHasNoExistingReturnRequest(int $orderEntityId): void
    {
        $collection = $this->orderReturnRequestCollectionFactory->create();
        $collection->addFieldToFilter('order_id', $orderEntityId);
        if ($collection->getSize() > 0) {
            throw new LocalizedException(
                __('A return request already exists for this order. Only one return is allowed per order.')
            );
        }
    }

    /**
     * @param array<int, array<string, mixed>> $submittedReturnItems
     */
    private function validateSubmittedReturnItems(OrderInterface $order, array $submittedReturnItems): void
    {
        $activeById = $this->orderReturnSalesItemEligibility->getActiveSalesOrderItemsByItemId($order);
        $eligibleFlip = array_flip($this->orderReturnSalesItemEligibility->getEligibleSalesOrderItemIds($order));

        foreach ($submittedReturnItems as $item) {
            if (empty($item['order_item_id'])) {
                throw new LocalizedException(__('Order item ID missing'));
            }
            $orderItemId = (int)$item['order_item_id'];
            if (empty($item['qty']) || (int)$item['qty'] <= 0) {
                throw new LocalizedException(__('Invalid quantity'));
            }
            if (!isset($activeById[$orderItemId])) {
                throw new LocalizedException(__('Item not part of order'));
            }
            if (!isset($eligibleFlip[$orderItemId])) {
                throw new LocalizedException(
                    __('This order line cannot be returned. Use the actual product line (not a parent bundle or configurable row).')
                );
            }
            $orderItem = $activeById[$orderItemId];
            if ((int)$item['qty'] > (float)$orderItem->getQtyOrdered()) {
                throw new LocalizedException(__('Qty exceeds ordered quantity'));
            }
        }
    }
}
