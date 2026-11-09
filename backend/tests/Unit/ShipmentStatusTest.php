<?php

namespace Tests\Unit;

use App\Enums\ShipmentStatus;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public function test_four_step_scanning_lifecycle_transitions(): void
    {
        // 1. Scan Kurir Pickup: menunggu_pickup -> berhasil_pickup
        $this->assertTrue(ShipmentStatus::MENUNGGU_PICKUP->canTransitionTo(ShipmentStatus::BERHASIL_PICKUP));

        // 2. Scan Warehouse Staff 1: berhasil_pickup -> diterima_di_gudang
        $this->assertTrue(ShipmentStatus::BERHASIL_PICKUP->canTransitionTo(ShipmentStatus::DITERIMA_DI_GUDANG));

        // 3. Scan Warehouse Staff 2: diterima_di_gudang -> dalam_pengiriman
        $this->assertTrue(ShipmentStatus::DITERIMA_DI_GUDANG->canTransitionTo(ShipmentStatus::DALAM_PENGIRIMAN));

        // 4. Scan Kurir Akhir: dalam_pengiriman -> diterima
        $this->assertTrue(ShipmentStatus::DALAM_PENGIRIMAN->canTransitionTo(ShipmentStatus::DITERIMA));
    }

    public function test_terminal_status_cannot_transition(): void
    {
        $this->assertFalse(ShipmentStatus::DITERIMA->canTransitionTo(ShipmentStatus::DALAM_PENGIRIMAN));
        $this->assertFalse(ShipmentStatus::DIBATALKAN->canTransitionTo(ShipmentStatus::DITERIMA_DI_GUDANG));
    }
}
