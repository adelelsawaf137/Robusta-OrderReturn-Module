<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Repository;

use Magento\Framework\Exception\NoSuchEntityException;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;
use Robusta\OrderReturn\Api\Repository\OrderReturnRequestRepositoryInterface;
use Robusta\OrderReturn\Model\OrderReturnRequestFactory;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest as ResourceModel;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest\CollectionFactory;

class OrderReturnRequestRepository implements OrderReturnRequestRepositoryInterface
{
    public function __construct(
        private readonly OrderReturnRequestFactory $factory,
        private readonly ResourceModel $resourceModel,
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    public function getById(int $id): OrderReturnRequestInterface
    {
        $model = $this->factory->create();
        $this->resourceModel->load($model, $id);

        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Return request not found'));
        }

        return $model;
    }

    public function getByOrderId(int $orderId): OrderReturnRequestInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(OrderReturnRequestInterface::ORDER_ID, $orderId);
        $collection->setPageSize(1);

        /** @var OrderReturnRequestInterface $model */
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Return request not found for this order.'));
        }

        return $model;
    }

    public function save(OrderReturnRequestInterface $model): OrderReturnRequestInterface
    {
        $this->resourceModel->save($model);
        return $model;
    }
}
