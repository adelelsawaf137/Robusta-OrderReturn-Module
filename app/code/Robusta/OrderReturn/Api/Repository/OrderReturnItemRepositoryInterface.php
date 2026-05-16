<?php

declare(strict_types=1);

namespace Robusta\OrderReturn\Api\Repository;

use Robusta\OrderReturn\Api\Data\OrderReturnItemInterface;

interface OrderReturnItemRepositoryInterface
{
    public function getById(int $id): OrderReturnItemInterface;

    public function save(OrderReturnItemInterface $model): OrderReturnItemInterface;
}
