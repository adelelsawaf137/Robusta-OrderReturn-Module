<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Controller\Adminhtml\ReturnRequest;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\PageFactory;

class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Robusta_OrderReturn::order_returns';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Robusta_OrderReturn::order_returns');
        $resultPage->getConfig()->getTitle()->prepend(__('Order Returns'));

        return $resultPage;
    }
}
