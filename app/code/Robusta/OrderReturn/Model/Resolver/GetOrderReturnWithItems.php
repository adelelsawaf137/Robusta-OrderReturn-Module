<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Robusta\OrderReturn\Model\Service\OrderReturnWithItemsGraphQlData;

class GetOrderReturnWithItems implements ResolverInterface
{
    public function __construct(
        private readonly OrderReturnWithItemsGraphQlData $orderReturnWithItemsGraphQlData
    ) {
    }

    /**
     * @param array<string, mixed>|null $value
     * @param array<string, mixed>|null $args
     * @return array<string, mixed>
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        array $value = null,
        array $args = null
    ) {
        return $this->orderReturnWithItemsGraphQlData->getByReturnRequestId(
            (int)($args['return_request_id'] ?? 0)
        );
    }
}
