<?php
declare(strict_types=1);

namespace Robusta\OrderReturn\Ui\Component\Listing\Column;

use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

class ReturnRequestViewLink extends Column
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $urlBuilder,
        private readonly Escaper $escaper,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            $returnRequestId = isset($item['id']) ? (int)$item['id'] : 0;
            if ($returnRequestId <= 0) {
                $item[$this->getData('name')] = '';
                continue;
            }
            $url = $this->urlBuilder->getUrl('orderreturn/returnrequest/view', ['id' => $returnRequestId]);
            $item[$this->getData('name')] = sprintf(
                '<a href="%s">%s</a>',
                $this->escaper->escapeUrl($url),
                $this->escaper->escapeHtml((string)$returnRequestId)
            );
        }
        unset($item);

        return $dataSource;
    }
}
