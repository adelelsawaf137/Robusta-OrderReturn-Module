<?php

namespace Robusta\OrderReturn\Model\Repository;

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

    public function save(OrderReturnItemInterface $model): OrderReturnItemInterface
    {
        $this->resourceModel->save($model);
        return $model;
    }
}