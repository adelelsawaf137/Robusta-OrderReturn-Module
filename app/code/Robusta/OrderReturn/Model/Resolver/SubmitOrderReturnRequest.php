<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Robusta\OrderReturn\Model\Service\OrderReturnSubmissionService;

class SubmitOrderReturnRequest implements ResolverInterface
{
    public function __construct(
        private readonly OrderReturnSubmissionService $orderReturnSubmissionService
    ) {
    }

    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        array $value = null,
        array $args = null
    ) {
        $request = $this->orderReturnSubmissionService->execute($args['input']);

        return [
            'id' => $request->getId(),
            'order_id' => $request->getOrderId(),
            'return_status' => $request->getReturnStatus(),
            'approval_status' => $request->getApprovalStatus(),
            'message' => __('Return request submitted successfully'),
        ];
    }
}
