<?php

namespace App\Enums;

enum PermissionAction: string
{
    case VIEW = 'view';
    case CREATE = 'create';
    case UPDATE = 'update';
    case DELETE = 'delete';
    case PRINT = 'print';
    case EXPORT = 'export';
    case APPROVE = 'approve';

    public function label(): string
    {
        return match ($this) {
            self::VIEW => __('m02.action_view'),
            self::CREATE => __('m02.action_create'),
            self::UPDATE => __('m02.action_update'),
            self::DELETE => __('m02.action_delete'),
            self::PRINT => __('m02.action_print'),
            self::EXPORT => __('m02.action_export'),
            self::APPROVE => __('m02.action_approve'),
        };
    }
}
