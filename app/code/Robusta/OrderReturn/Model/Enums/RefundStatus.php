<?php

namespace Robusta\OrderReturn\Model\Enums;

class RefundStatus
{
    const PENDING   = 'pending';
    const APPROVED  = 'approved';
    const IN_PROGRESS = 'in_progress';
    const REFUNDED  = 'refunded';
    const REJECTED  = 'rejected';

    public static function getAll(): array
    {
        return [
            self::PENDING,
            self::APPROVED,
            self::IN_PROGRESS,
            self::REFUNDED,
            self::REJECTED,
        ];
    }
    public static function getOptions(): array
    {
        return [
            self::PENDING => __('Pending'),
            self::APPROVED => __('Approved'),
            self::IN_PROGRESS => __('In Progress'),
            self::REFUNDED => __('Refunded'),
            self::REJECTED => __('Rejected'),
        ];
    }
}