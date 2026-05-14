<?php

namespace Robusta\OrderReturn\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class OrderReturnItem extends AbstractDb
{
    public const MAIN_TABLE = 'robusta_return_order_items_request';
    public const ID_FIELD_NAME = 'id';

    protected function _construct()
    {
        $this->_init(self::MAIN_TABLE, self::ID_FIELD_NAME);
    }
}
