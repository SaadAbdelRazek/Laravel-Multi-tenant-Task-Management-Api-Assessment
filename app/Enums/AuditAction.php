<?php

namespace App\Enums;

enum AuditAction: string
{
    case CREATED = 'created';
    case UPDATED = 'updated';
    case DELETED = 'deleted';
    case VIEWED = 'viewed';
    case FAILED_AUTHORIZATION = 'failed_authorization';

    /**
     * Get all available action values
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}