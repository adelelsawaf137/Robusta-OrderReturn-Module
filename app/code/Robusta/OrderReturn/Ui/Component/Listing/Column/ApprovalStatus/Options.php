<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Ui\Component\Listing\Column\ApprovalStatus;

use Magento\Framework\Data\OptionSourceInterface;
use Robusta\OrderReturn\Model\Enums\ApprovalStatus;

class Options implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        $options = [];
        foreach (ApprovalStatus::getAll() as $value) {
            $options[] = [
                'value' => $value,
                'label' => ApprovalStatus::getOptions()[$value] ?? $value,
            ];
        }
        return $options;
    }
}
