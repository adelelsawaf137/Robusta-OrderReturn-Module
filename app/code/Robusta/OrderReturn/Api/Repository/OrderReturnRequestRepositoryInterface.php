<?php

declare(strict_types=1);

namespace Robusta\OrderReturn\Api\Repository;

use Robusta\OrderReturn\Api\Data\OrderReturnRequestInterface;

interface OrderReturnRequestRepositoryInterface
{
    public function getById(int $id): OrderReturnRequestInterface;

    public function save(OrderReturnRequestInterface $model): OrderReturnRequestInterface;
}
