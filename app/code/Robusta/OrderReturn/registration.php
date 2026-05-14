<?php
declare(strict_types=1);

namespace Robusta\OrderReturn;

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'Robusta_OrderReturn',
    __DIR__
);