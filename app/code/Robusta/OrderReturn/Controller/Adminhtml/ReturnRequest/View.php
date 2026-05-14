<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Controller\Adminhtml\ReturnRequest;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Framework\View\Result\PageFactory;
use Robusta\OrderReturn\Api\Repository\OrderReturnRequestRepositoryInterface;

class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Robusta_OrderReturn::order_returns';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory,
        private readonly OrderReturnRequestRepositoryInterface $returnRequestRepository,
        private readonly OrderRepositoryInterface $orderRepository
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $id = (int)$this->getRequest()->getParam('id');
        if ($id <= 0) {
            $this->messageManager->addErrorMessage(__('Return request not specified.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }

        try {
            $returnRequest = $this->returnRequestRepository->getById($id);
            $this->orderRepository->get((int)$returnRequest->getOrderId());
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('Return request or order could not be loaded.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Robusta_OrderReturn::order_returns');
        $resultPage->getConfig()->getTitle()->prepend(__('Return #%1', $id));

        return $resultPage;
    }
}
