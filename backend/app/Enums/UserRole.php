<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPPLIER = 'supplier';
    case CUSTOMER = 'customer';
    case KEPALA_GUDANG = 'kepala_gudang';
    case WAREHOUSE_STAFF = 'warehouse_staff';
    case DRIVER = 'driver';

    public function label(): string
    {
        return match ($this) {
            self::SUPPLIER => 'Supplier / Pengirim',
            self::CUSTOMER => 'Customer / Buyer',
            self::KEPALA_GUDANG => 'Kepala Gudang',
            self::WAREHOUSE_STAFF => 'Warehouse Staff',
            self::DRIVER => 'Driver / Kurir',
        };
    }
}
