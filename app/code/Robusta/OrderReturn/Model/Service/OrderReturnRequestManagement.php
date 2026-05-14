<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Service;

use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Api\Data\OrderInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;
use Robusta\OrderReturn\Api\Repository\OrderReturnRequestRepositoryInterface;
use Robusta\OrderReturn\Model\Enums\ApprovalStatus;
use Robusta\OrderReturn\Model\Enums\ReturnStatus;
use Robusta\OrderReturn\Model\OrderReturnRequestFactory;

/**
 * Application-level operations on an order return request (header). Add load/update here when you expose GET/EDIT APIs.
 */
final class OrderReturnRequestManagement
{
    public function __construct(
        private readonly OrderReturnRequestFactory $orderReturnRequestFactory,
        private readonly OrderReturnRequestRepositoryInterface $orderReturnRequestRepository,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * @param string|null $orderReturnRequestReason Optional note for the whole return (payload field "reason").
     */
    public function createPendingReturnRequest(
        OrderInterface $order,
        ?string $orderReturnRequestReason
    ): OrderReturnRequestInterface {
        $request = $this->orderReturnRequestFactory->create();
        $request->setOrderId((int)$order->getEntityId());
        $request->setReturnReason($orderReturnRequestReason);
        $request->setReturnStatus(ReturnStatus::PENDING);
        $request->setApprovalStatus(ApprovalStatus::PENDING);
        $request->setReturnIssueDate($this->dateTime->gmtDate());
        $request->setReturnCompletionDate(null);

        $this->orderReturnRequestRepository->save($request);

        return $this->orderReturnRequestRepository->getById((int)$request->getId());
    }
}
