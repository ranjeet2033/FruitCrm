<?php

namespace App\Policies;

use App\Models\PrintFormat;
use App\Models\User;

class PrintFormatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('print_formats.view') || $user->can('settings.manage');
    }

    public function update(User $user, PrintFormat $format): bool
    {
        return $user->can('print_formats.edit') || $user->can('settings.manage');
    }
}
