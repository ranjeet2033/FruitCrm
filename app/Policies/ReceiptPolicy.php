<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;

class ReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('receipts.view') || $user->can('collection.view') || $user->can('collection.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('receipts.add') || $user->can('collection.manage');
    }

    public function delete(User $user, Receipt $receipt): bool
    {
        return $user->can('receipts.delete') || $user->can('collection.manage');
    }
}
