<?php

namespace Robusta\OrderReturn\Model\Repository;

use Magento\Framework\Exception\NoSuchEntityException;
use Robusta\OrderReturn\Api\Repository\OrderReturnItemRepositoryInterface;
use Robusta\OrderReturn\Api\Data\OrderReturnItemInterface;
use Robusta\OrderReturn\Model\OrderReturnItemFactory;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem as OrderReturnItemResource;

class OrderReturnItemRepository implements OrderReturnItemRepositoryInterface
{
    public function __construct(
        private OrderReturnItemFactory $factory,
        private OrderReturnItemResource $resourceModel
    ) {}

    public function getById(int $id): OrderReturnItemInterface
    {
        $model = $this->factory->create();
        $this->resourceModel->load($model, $id);

        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Return item not found'));
        }

        return $model;
    }

    public function save(OrderReturnItemInterface $model): OrderReturnItemInterface
    {
        $this->resourceModel->save($model);
        return $model;
    }
}