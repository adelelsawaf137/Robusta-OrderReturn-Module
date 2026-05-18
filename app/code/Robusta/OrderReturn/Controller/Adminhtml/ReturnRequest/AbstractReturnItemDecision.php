<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Controller\Adminhtml\ReturnRequest;

use Magento\Backend\App\Action;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;

abstract class AbstractReturnItemDecision extends Action
{
    protected function getReturnRequestIdFromRequest(): int
    {
        return (int)$this->getRequest()->getParam('id');
    }

    protected function getReturnItemIdFromRequest(): int
    {
        return (int)$this->getRequest()->getParam('item_id');
    }

    protected function createRedirectToView(int $returnRequestId): Redirect
    {
        return $this->resultRedirectFactory->create()->setPath('*/*/view', ['id' => $returnRequestId]);
    }

    protected function createRedirectToIndex(): Redirect
    {
        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }

    protected function redirectWhenIdsMissing(): Redirect
    {
        $this->messageManager->addErrorMessage(__('Return request or item was not specified.'));

        return $this->createRedirectToIndex();
    }

    protected function handleDecisionFailure(\Throwable $e, string $genericMessage): void
    {
        if ($e instanceof LocalizedException) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return;
        }

        $this->messageManager->addExceptionMessage($e, $genericMessage);
    }
}
