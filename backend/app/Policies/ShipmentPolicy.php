<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->role === UserRole::KEPALA_GUDANG || $user->role === UserRole::WAREHOUSE_STAFF) {
            return true;
        }

        if ($user->role === UserRole::SUPPLIER) {
            return $shipment->supplier_id === $user->id;
        }

        if ($user->role === UserRole::CUSTOMER) {
            return $shipment->customer_id === $user->id;
        }

        if ($user->role === UserRole::DRIVER) {
            return $shipment->manifestItems()
                ->whereHas('manifest', fn ($q) => $q->where('driver_id', $user->id))
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::SUPPLIER || $user->role === UserRole::KEPALA_GUDANG;
    }

    public function updateStatusAsStaff(User $user): bool
    {
        return $user->role === UserRole::WAREHOUSE_STAFF || $user->role === UserRole::KEPALA_GUDANG;
    }

    public function updateStatusAsDriver(User $user, Shipment $shipment): bool
    {
        if ($user->role !== UserRole::DRIVER) {
            return false;
        }

        return $shipment->manifestItems()
            ->whereHas('manifest', fn ($q) => $q->where('driver_id', $user->id))
            ->exists();
    }
}
