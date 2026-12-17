<?php

namespace App\Enums;

enum UserLocale: string
{
    case EN = 'en';
    case HI = 'hi';

    public function label(): string
    {
        return match ($this) {
            self::EN => 'English',
            self::HI => 'हिन्दी',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::EN => 'EN',
            self::HI => 'हिं',
        };
    }
}
