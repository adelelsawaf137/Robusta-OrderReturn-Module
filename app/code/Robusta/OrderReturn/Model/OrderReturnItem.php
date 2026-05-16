<?php

namespace Robusta\OrderReturn\Model;

use Magento\Framework\Model\AbstractModel;
use Robusta\OrderReturn\Api\Data\OrderReturnItemInterface;

class OrderReturnItem extends AbstractModel implements OrderReturnItemInterface
{
    protected function _construct()
    {
        $this->_init(\Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem::class);
    }

    public function getImages(): array
    {
        $images = $this->getData('images');

        if (!$images) {
            return [];
        }

        return is_array($images) ? $images : json_decode($images, true);
    }

    public function setImages(array $images)
    {
        return $this->setData('images', json_encode($images));
    }

    public function getRequestId()
    {
        return $this->getData(OrderReturnItemInterface::REQUEST_ID);
    }

    public function getOrderItemId()
    {
        return $this->getData(OrderReturnItemInterface::ORDER_ITEM_ID);
    }

    public function getQty()
    {
        return $this->getData(OrderReturnItemInterface::QTY);
    }

    public function getRefundAmount()
    {
        return $this->getData(OrderReturnItemInterface::REFUND_AMOUNT);
    }

    public function getRefundStatus()
    {
        return $this->getData(OrderReturnItemInterface::REFUND_STATUS);
    }

    public function getApprovalStatus()
    {
        return $this->getData(OrderReturnItemInterface::APPROVAL_STATUS);
    }

    public function getReturnReason(): ?string
    {
        $v = $this->getData(OrderReturnItemInterface::RETURN_REASON);
        return $v !== null && $v !== '' ? (string)$v : null;
    }

    public function getRejectionReason(): ?string
    {
        $v = $this->getData(OrderReturnItemInterface::REJECTION_REASON);
        return $v !== null && $v !== '' ? (string)$v : null;
    }

    public function setRequestId($id)
    {
        return $this->setData(OrderReturnItemInterface::REQUEST_ID, $id);
    }

    public function setOrderItemId($id)
    {
        return $this->setData(OrderReturnItemInterface::ORDER_ITEM_ID, $id);
    }

    public function setQty($qty)
    {
        return $this->setData(OrderReturnItemInterface::QTY, $qty);
    }

    public function setRefundAmount($amount)
    {
        return $this->setData(OrderReturnItemInterface::REFUND_AMOUNT, $amount);
    }

    public function setRefundStatus($status)
    {
        return $this->setData(OrderReturnItemInterface::REFUND_STATUS, $status);
    }

    public function setApprovalStatus($status)
    {
        return $this->setData(OrderReturnItemInterface::APPROVAL_STATUS, $status);
    }

    public function setReturnReason(?string $reason)
    {
        return $this->setData(OrderReturnItemInterface::RETURN_REASON, $reason);
    }

    public function setRejectionReason(?string $reason)
    {
        return $this->setData(OrderReturnItemInterface::REJECTION_REASON, $reason);
    }
}