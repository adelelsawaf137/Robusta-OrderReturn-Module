<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Service;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Robusta\OrderReturn\Api\Data\OrderReturnItemInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;
use Robusta\OrderReturn\Api\Repository\OrderReturnItemRepositoryInterface;
use Robusta\OrderReturn\Api\Repository\OrderReturnRequestRepositoryInterface;
use Robusta\OrderReturn\Model\Enums\ApprovalStatus;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem\Collection;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem\CollectionFactory as OrderReturnItemCollectionFactory;

/**
 * Approve or reject return items and keep the parent order return request in sync.
 */
final class OrderReturnApprovalService
{
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly OrderReturnItemRepositoryInterface $orderReturnItemRepository,
        private readonly OrderReturnRequestRepositoryInterface $orderReturnRequestRepository,
        private readonly OrderReturnItemCollectionFactory $orderReturnItemCollectionFactory
    ) {
    }

    public function approve(int $returnItemId, ?int $expectedReturnRequestId = null): OrderReturnRequestInterface
    {
        return $this->runInTransaction(function () use ($returnItemId, $expectedReturnRequestId): OrderReturnRequestInterface {
            $returnItem = $this->loadPendingReturnItem($returnItemId, $expectedReturnRequestId);

            $returnItem->setApprovalStatus(ApprovalStatus::APPROVED);
            $returnItem->setRejectionReason(null);
            $this->orderReturnItemRepository->save($returnItem);

            return $this->syncReturnRequest((int)$returnItem->getRequestId());
        });
    }

    public function reject(
        int $returnItemId,
        string $rejectionReason,
        ?int $expectedReturnRequestId = null
    ): OrderReturnRequestInterface {
        $rejectionReason = trim($rejectionReason);
        if ($rejectionReason === '') {
            throw new LocalizedException(__('A rejection reason is required when rejecting a return item.'));
        }

        return $this->runInTransaction(function () use (
            $returnItemId,
            $rejectionReason,
            $expectedReturnRequestId
        ): OrderReturnRequestInterface {
            $returnItem = $this->loadPendingReturnItem($returnItemId, $expectedReturnRequestId);

            $returnItem->setApprovalStatus(ApprovalStatus::REJECTED);
            $returnItem->setRejectionReason($rejectionReason);
            $this->orderReturnItemRepository->save($returnItem);

            return $this->syncReturnRequest((int)$returnItem->getRequestId());
        });
    }

    public function canBeApproved(int $returnItemId, ?int $expectedReturnRequestId = null): bool
    {
        if ($returnItemId <= 0) {
            return false;
        }

        try {
            $returnItem = $this->orderReturnItemRepository->getById($returnItemId);
        } catch (NoSuchEntityException) {
            return false;
        }

        if ($expectedReturnRequestId !== null
            && (int)$returnItem->getRequestId() !== $expectedReturnRequestId
        ) {
            return false;
        }

        return (string)$returnItem->getApprovalStatus() === ApprovalStatus::PENDING;
    }

    /**
     * Sets return request approval from its items (any approved wins; all rejected → rejected).
     */
    public function syncReturnRequest(int $returnRequestId): OrderReturnRequestInterface
    {
        $returnItems = $this->loadReturnItemsByRequestId($returnRequestId);

        if ($returnItems->getSize() === 0) {
            return $this->orderReturnRequestRepository->getById($returnRequestId);
        }

        $returnRequest = $this->orderReturnRequestRepository->getById($returnRequestId);
        $approval = $this->resolveReturnRequestApproval($returnItems);

        $returnRequest->setApprovalStatus($approval['status']);
        $returnRequest->setRejectionReason($approval['rejection_reason']);

        return $this->orderReturnRequestRepository->save($returnRequest);
    }

    private function loadPendingReturnItem(int $returnItemId, ?int $expectedReturnRequestId): OrderReturnItemInterface
    {
        if ($returnItemId <= 0) {
            throw new LocalizedException(__('Return item ID is required.'));
        }

        try {
            $returnItem = $this->orderReturnItemRepository->getById($returnItemId);
        } catch (NoSuchEntityException) {
            throw new LocalizedException(__('Return item not found.'));
        }

        if ($expectedReturnRequestId !== null
            && (int)$returnItem->getRequestId() !== $expectedReturnRequestId
        ) {
            throw new LocalizedException(__('Return item does not belong to this return request.'));
        }

        $status = (string)$returnItem->getApprovalStatus();
        if ($status !== ApprovalStatus::PENDING) {
            throw new LocalizedException(
                __('This return item has already been %1.', ApprovalStatus::getOptions()[$status] ?? $status)
            );
        }

        return $returnItem;
    }

    private function loadReturnItemsByRequestId(int $returnRequestId): Collection
    {
        $collection = $this->orderReturnItemCollectionFactory->create();
        $collection->addFieldToFilter(OrderReturnItemInterface::REQUEST_ID, $returnRequestId);
        $collection->setOrder(OrderReturnItemInterface::ID, 'ASC');

        return $collection;
    }

    /**
     * @return array{status: string, rejection_reason: ?string}
     */
    private function resolveReturnRequestApproval(Collection $returnItems): array
    {
        $hasApproved = false;
        $allRejected = true;
        $firstRejectedReason = null;

        foreach ($returnItems as $item) {
            $status = (string)$item->getApprovalStatus();

            if ($status === ApprovalStatus::APPROVED) {
                $hasApproved = true;
            }
            if ($status !== ApprovalStatus::REJECTED) {
                $allRejected = false;
            }
            if ($status === ApprovalStatus::REJECTED && $firstRejectedReason === null) {
                $firstRejectedReason = $this->trimRejectionReason($item->getRejectionReason());
            }
        }

        if ($hasApproved) {
            return ['status' => ApprovalStatus::APPROVED, 'rejection_reason' => null];
        }
        if ($allRejected) {
            return ['status' => ApprovalStatus::REJECTED, 'rejection_reason' => $firstRejectedReason];
        }

        return ['status' => ApprovalStatus::PENDING, 'rejection_reason' => null];
    }

    private function trimRejectionReason(?string $reason): ?string
    {
        if ($reason === null) {
            return null;
        }
        $trimmed = trim($reason);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param callable(): OrderReturnRequestInterface $operation
     */
    private function runInTransaction(callable $operation): OrderReturnRequestInterface
    {
        $connection = $this->resourceConnection->getConnection();

        try {
            $connection->beginTransaction();
            $result = $operation();
            $connection->commit();

            return $result;
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }
}
