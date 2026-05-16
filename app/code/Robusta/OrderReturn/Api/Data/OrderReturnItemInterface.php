<?php

namespace Robusta\OrderReturn\Api\Data;

interface OrderReturnItemInterface
{

    const ID = 'id';
    const REQUEST_ID = 'order_return_request_id';
    const ORDER_ITEM_ID = 'sales_order_item_id';
    const QTY = 'quantity';
    const REFUND_STATUS = 'refund_status';
    const APPROVAL_STATUS = 'return_approval_status';
    const REJECTION_REASON = 'return_rejection_reason';
    const REFUND_AMOUNT = 'refund_amount';
    const RETURN_REASON = 'return_reason';

    public function getId();
    public function getRequestId();
    public function getOrderItemId();
    public function getQty();
    public function getRefundAmount();
    public function getRefundStatus();
    public function getApprovalStatus();
    public function getReturnReason(): ?string;
    public function getRejectionReason(): ?string;

    public function setRequestId($id);
    public function setOrderItemId($id);
    public function setQty($qty);
    public function setRefundAmount($amount);
    public function setRefundStatus($status);
    public function setApprovalStatus($status);
    public function setReturnReason(?string $reason);
    public function setRejectionReason(?string $reason);
}