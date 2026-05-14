<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\ResourceModel\OrderReturnRequest\Grid;

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface as FetchStrategy;
use Magento\Framework\Data\Collection\EntityFactoryInterface as EntityFactory;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Psr\Log\LoggerInterface as Logger;

class Collection extends SearchResult
{
    protected function _initSelect()
    {
        parent::_initSelect();

        $this->getSelect()->joinInner(
            ['sales_order' => $this->getTable('sales_order')],
            'main_table.order_id = sales_order.entity_id',
            ['increment_id', 'base_currency_code', 'store_id']
        );

        $itemsTable = $this->getTable('robusta_return_order_items_request');
        $subSelect = $this->getConnection()->select()->from(
            ['i' => $itemsTable],
            [
                'order_return_request_id',
                'total_refund_amount' => new Expression('COALESCE(SUM(i.refund_amount), 0)'),
            ]
        )->group('i.order_return_request_id');

        $this->getSelect()->joinLeft(
            ['items_agg' => $subSelect],
            'items_agg.order_return_request_id = main_table.id',
            ['total_refund_amount' => new Expression('COALESCE(items_agg.total_refund_amount, 0)')]
        );

        $this->addFilterToMap('id', 'main_table.id');
        $this->addFilterToMap('order_id', 'main_table.order_id');
        $this->addFilterToMap('increment_id', 'sales_order.increment_id');
        $this->addFilterToMap('approval_status', 'main_table.approval_status');
        $this->addFilterToMap('return_issue_date', 'main_table.return_issue_date');
        $this->addFilterToMap('total_refund_amount', 'items_agg.total_refund_amount');
        $this->addFilterToMap('base_currency_code', 'sales_order.base_currency_code');
        $this->addFilterToMap('store_id', 'sales_order.store_id');

        return $this;
    }
}
