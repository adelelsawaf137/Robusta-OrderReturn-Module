<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Controller\Adminhtml\ReturnRequest;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Robusta\OrderReturn\Model\Service\OrderReturnApprovalService;

class ApproveItem extends AbstractReturnItemDecision implements HttpPostActionInterface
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

        try {
            $this->orderReturnApprovalService->approve($returnItemId, $returnRequestId);
            $this->messageManager->addSuccessMessage(__('Return item was approved.'));
        } catch (\Throwable $e) {
            $this->handleDecisionFailure($e, __('Could not approve the return item.'));
        }

        return $this->createRedirectToView($returnRequestId);
    }
}
