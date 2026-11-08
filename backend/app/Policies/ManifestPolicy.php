<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Manifest;
use App\Models\User;

class ManifestPolicy
{
    public function view(User $user, Manifest $manifest): bool
    {
        if ($user->role === UserRole::KEPALA_GUDANG || $user->role === UserRole::WAREHOUSE_STAFF) {
            return true;
        }

        if ($user->role === UserRole::DRIVER) {
            return $manifest->driver_id === $user->id;
        }

        return false;
    }

    public function manage(User $user): bool
    {
        return $user->role === UserRole::WAREHOUSE_STAFF || $user->role === UserRole::KEPALA_GUDANG;
    }
}
