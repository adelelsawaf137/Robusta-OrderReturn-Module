<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Service;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\Order\Item as OrderItemModel;

/**
 * Rules for which sales order items may appear on a return (shared by validation and saving items).
 */
final class OrderReturnSalesItemEligibility
{
    public function isDeletedOrderItem(OrderItemInterface $item): bool
    {
        return $item instanceof OrderItemModel && $item->isDeleted();
    }

    /**
     * IDs of sales order items allowed on a return (child SKUs under configurable/bundle, etc.; not composite parents).
     *
     * @return int[]
     */
    public function getEligibleSalesOrderItemIds(OrderInterface $order): array
    {
        $items = $order->getItems() ?? [];
        if ($items === []) {
            return [];
        }

        $parentIdsHavingChildren = $this->mapParentIdsThatHaveChildLines($items);

        return $this->collectEligibleItemIds($items, $parentIdsHavingChildren);
    }

    /**
     * @param iterable<OrderItemInterface> $items
     * @return array<int, true>
     */
    private function mapParentIdsThatHaveChildLines(iterable $items): array
    {
        $parentIdsHavingChildren = [];
        foreach ($items as $item) {
            if ($this->isDeletedOrderItem($item)) {
                continue;
            }
            $parentId = (int)$item->getParentItemId();
            if ($parentId !== 0) {
                $parentIdsHavingChildren[$parentId] = true;
            }
        }

        return $parentIdsHavingChildren;
    }

    /**
     * @param iterable<OrderItemInterface> $items
     * @param array<int, true> $parentIdsHavingChildren
     * @return int[]
     */
    private function collectEligibleItemIds(iterable $items, array $parentIdsHavingChildren): array
    {
        $eligible = [];
        foreach ($items as $item) {
            if ($this->isDeletedOrderItem($item)) {
                continue;
            }
            $itemId = (int)$item->getItemId();
            if ($itemId === 0) {
                continue;
            }
            if ((int)$item->getParentItemId() !== 0) {
                $eligible[$itemId] = true;
                continue;
            }
            if (!isset($parentIdsHavingChildren[$itemId])) {
                $eligible[$itemId] = true;
            }
        }

        return array_keys($eligible);
    }

    /**
     * @return array<int, OrderItemInterface>
     */
    public function getActiveSalesOrderItemsByItemId(OrderInterface $order): array
    {
        $map = [];
        foreach ($order->getItems() ?? [] as $item) {
            if ($this->isDeletedOrderItem($item)) {
                continue;
            }
            $id = (int)$item->getItemId();
            if ($id !== 0) {
                $map[$id] = $item;
            }
        }

        return $map;
    }

    /**
     * @return array<int, OrderItemInterface>
     */
    public function getEligibleSalesOrderItemsByItemId(OrderInterface $order): array
    {
        $eligible = array_flip($this->getEligibleSalesOrderItemIds($order));
        $map = [];
        foreach ($order->getItems() ?? [] as $item) {
            if ($this->isDeletedOrderItem($item)) {
                continue;
            }
            $id = (int)$item->getItemId();
            if (isset($eligible[$id])) {
                $map[$id] = $item;
            }
        }

        return $map;
    }
}
