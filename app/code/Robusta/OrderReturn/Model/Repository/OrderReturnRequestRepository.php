<?php

namespace Robusta\OrderReturn\Model\Repository;

use Robusta\OrderReturn\Api\Repository\OrderReturnRequestRepositoryInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;
use Robusta\OrderReturn\Model\OrderReturnRequestFactory;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest as ResourceModel;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\CouldNotSaveException;

class OrderReturnRequestRepository implements OrderReturnRequestRepositoryInterface
{
    public function __construct(
        private OrderReturnRequestFactory $factory,
        private ResourceModel $resourceModel
    ) {}

    public function getById(int $id): OrderReturnRequestInterface
    {
        $model = $this->factory->create();
        $this->resourceModel->load($model, $id);

        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Return request not found'));
        }

        return $model;
    }

    public function save(OrderReturnRequestInterface $model): OrderReturnRequestInterface
    {
        $this->resourceModel->save($model);
        return $model;
    }
}