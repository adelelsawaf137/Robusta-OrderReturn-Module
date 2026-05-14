<?php   

namespace Robusta\OrderReturn\Model\Enums;


class ApprovalStatus 
{
    const PENDING   = 'pending';
    const APPROVED  = 'approved';
    const REJECTED  = 'rejected';

    public static function getAll(): array
    {
        return [
            self::PENDING,
            self::APPROVED,
            self::REJECTED,
        ];
    }
    public static function getOptions(): array
    {
        return [
            self::PENDING => __('Pending'),
            self::APPROVED => __('Approved'),
            self::REJECTED => __('Rejected'),
        ];
    }
}