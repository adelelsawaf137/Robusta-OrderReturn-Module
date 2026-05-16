<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Controller\Adminhtml\ReturnRequest;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Robusta\OrderReturn\Model\Service\OrderReturnApprovalService;

class RejectItem extends AbstractReturnItemDecision implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Robusta_OrderReturn::order_returns';

    public function __construct(
        Context $context,
        private readonly OrderReturnApprovalService $orderReturnApprovalService
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $returnRequestId = $this->getReturnRequestIdFromRequest();
        $returnItemId = $this->getReturnItemIdFromRequest();

        if ($returnRequestId <= 0 || $returnItemId <= 0) {
            return $this->redirectWhenIdsMissing();
        }

        $rejectionReason = (string)$this->getRequest()->getParam('rejection_reason', '');

        try {
            $this->orderReturnApprovalService->reject($returnItemId, $rejectionReason, $returnRequestId);
            $this->messageManager->addSuccessMessage(__('Return item was rejected.'));
        } catch (\Throwable $e) {
            $this->handleDecisionFailure($e, __('Could not reject the return item.'));
        }

        return $this->createRedirectToView($returnRequestId);
    }
}
