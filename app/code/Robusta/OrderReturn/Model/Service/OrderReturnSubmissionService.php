<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Service;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;

/**
 * Runs the order return submission use case inside one database transaction.
 */
class OrderReturnSubmissionService
{
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly OrderReturnSubmissionValidator $orderReturnSubmissionValidator,
        private readonly OrderReturnRequestManagement $orderReturnRequestManagement,
        private readonly OrderReturnItemManagement $orderReturnItemManagement
    ) {
    }

    /**
     * @param array{order_id?: int|string, reason?: string|null, items?: array<int, array<string, mixed>>} $data
     */
    public function execute(array $data): OrderReturnRequestInterface
    {
        $connection = $this->resourceConnection->getConnection();

        try {
            $connection->beginTransaction();

            $order = $this->orderReturnSubmissionValidator->validate($data);

            $orderReturnRequestReason = $this->extractOrderReturnRequestReasonFromPayload($data);
            $returnRequest = $this->orderReturnRequestManagement->createPendingReturnRequest($order, $orderReturnRequestReason);

            if ((int)$returnRequest->getId() <= 0) {
                throw new LocalizedException(__('Order return request was not created properly.'));
            }

            $this->orderReturnItemManagement->addReturnItems($returnRequest, $order, $data['items']);

            $connection->commit();

            return $returnRequest;
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    /**
     * Optional free-text reason for the whole return (GraphQL / API field "reason" on the request, not per item).
     *
     * @param array<string, mixed> $data
     */
    private function extractOrderReturnRequestReasonFromPayload(array $data): ?string
    {
        if (!isset($data['reason']) || !is_string($data['reason'])) {
            return null;
        }
        $trimmed = trim($data['reason']);

        return $trimmed !== '' ? $trimmed : null;
    }
}
