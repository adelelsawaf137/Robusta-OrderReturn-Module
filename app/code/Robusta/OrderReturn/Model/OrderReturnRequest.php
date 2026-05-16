<?php

namespace Robusta\OrderReturn\Model;

use Magento\Framework\Model\AbstractModel;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;

class OrderReturnRequest extends AbstractModel implements OrderReturnRequestInterface
{
    protected function _construct()
    {
        $this->_init(\Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest::class);
    }

    public function getOrderId()
    {
        return $this->getData(OrderReturnRequestInterface::ORDER_ID);
    }

    public function getReturnStatus()
    {
        return $this->getData(OrderReturnRequestInterface::RETURN_STATUS);
    }

    public function getApprovalStatus()
    {
        return $this->getData(OrderReturnRequestInterface::APPROVAL_STATUS);
    }

    public function getReturnReason()
    {
        return $this->getData(OrderReturnRequestInterface::RETURN_REASON);
    }

    public function getRejectionReason(): ?string
    {
        $v = $this->getData(OrderReturnRequestInterface::REJECTION_REASON);
        return $v !== null && $v !== '' ? (string)$v : null;
    }

    public function getReturnIssueDate()
    {
        return $this->getData(OrderReturnRequestInterface::RETURN_ISSUE_DATE);
    }

    public function getReturnCompletionDate()
    {
        return $this->getData(OrderReturnRequestInterface::RETURN_COMPLETION_DATE);
    }

    public function setOrderId($orderId)
    {
        return $this->setData(OrderReturnRequestInterface::ORDER_ID, $orderId);
    }

    public function setReturnStatus($status)
    {
        return $this->setData(OrderReturnRequestInterface::RETURN_STATUS, $status);
    }

    public function setApprovalStatus($status)
    {
        return $this->setData(OrderReturnRequestInterface::APPROVAL_STATUS, $status);
    }

    public function setReturnReason($reason)
    {
        return $this->setData(OrderReturnRequestInterface::RETURN_REASON, $reason);
    }

    public function setRejectionReason(?string $reason)
    {
        return $this->setData(OrderReturnRequestInterface::REJECTION_REASON, $reason);
    }

    public function setReturnIssueDate($date)
    {
        return $this->setData(OrderReturnRequestInterface::RETURN_ISSUE_DATE, $date);
    }

    public function setReturnCompletionDate($date)
    {
        return $this->setData(OrderReturnRequestInterface::RETURN_COMPLETION_DATE, $date);
    }
}