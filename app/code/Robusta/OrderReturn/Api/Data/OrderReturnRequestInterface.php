<?php

namespace Robusta\OrderReturn\Api\Data;

interface OrderReturnRequestInterface
{
    const ID = 'id';

    const ORDER_ID = 'order_id';
    const RETURN_STATUS = 'return_status';
    const APPROVAL_STATUS = 'approval_status';
    const REJECTION_REASON = 'rejection_reason';
    const RETURN_REASON = 'return_reason';
    const RETURN_COMPLETION_DATE = 'return_completion_date';
    const RETURN_ISSUE_DATE = 'return_issue_date';

    public function getId();
    public function getOrderId();
    public function getReturnStatus();
    public function getApprovalStatus();
    public function getReturnReason();
    public function getRejectionReason(): ?string;
    public function getReturnIssueDate();
    public function getReturnCompletionDate();

    public function setOrderId($orderId);
    public function setReturnStatus($status);
    public function setApprovalStatus($status);
    public function setReturnReason($reason);
    public function setRejectionReason(?string $reason);
    public function setReturnIssueDate($date);
    public function setReturnCompletionDate($date);
}