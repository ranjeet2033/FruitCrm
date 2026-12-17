<?php

namespace App\Enums;

enum LoginEventType: string
{
    case LOGIN = 'login';
    case LOGOUT = 'logout';
    case FAILED = 'failed';
    case TIMEOUT = 'timeout';

    public function label(): string
    {
        return match ($this) {
            self::LOGIN => __('m02.event_login'),
            self::LOGOUT => __('m02.event_logout'),
            self::FAILED => __('m02.event_failed'),
            self::TIMEOUT => __('m02.event_timeout'),
        };
    }
}
