<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Billing;
use App\Models\User;

class BillingPolicy
{
    public function view(User $user, Billing $billing): bool
    {
        if ($user->role === UserRole::KEPALA_GUDANG || $user->role === UserRole::WAREHOUSE_STAFF) {
            return true;
        }

        if ($user->role === UserRole::SUPPLIER) {
            return $billing->supplier_id === $user->id;
        }

        return false;
    }

    public function manage(User $user): bool
    {
        return $user->role === UserRole::KEPALA_GUDANG;
    }
}
