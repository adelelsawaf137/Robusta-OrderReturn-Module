<?php

namespace Robusta\OrderReturn\Model\Enums;

class ReturnStatus
{
    const PENDING   = 'pending';
    const IN_PROGRESS = 'in_progress';
    const COMPLETED = 'completed';
    const REJECTED = 'rejected';

    public static function getAll(): array
    {
        return [
            self::PENDING,
            self::IN_PROGRESS,
            self::COMPLETED,
            self::REJECTED,
        ];
    }
    public static function getOptions(): array
    {
        return [
            self::PENDING => __('Pending'),
            self::IN_PROGRESS => __('In Progress'),
            self::COMPLETED => __('Completed'),
            self::REJECTED => __('Rejected'),
        ];
    }
}