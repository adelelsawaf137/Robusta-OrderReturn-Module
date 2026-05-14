<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Robusta\OrderReturn\Model\OrderReturnItem;
use Robusta\OrderReturn\Model\ResourceModel\OrderReturnItem as OrderReturnItemResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(OrderReturnItem::class, OrderReturnItemResource::class);
    }
}
