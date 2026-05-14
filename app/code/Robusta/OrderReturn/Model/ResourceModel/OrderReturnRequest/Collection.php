<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Robusta\OrderReturn\Model\OrderReturnRequest;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest as OrderReturnRequestResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(OrderReturnRequest::class, OrderReturnRequestResource::class);
    }
}
