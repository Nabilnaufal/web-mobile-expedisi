<?php

namespace Tests\Feature;

use App\Enums\ManifestStatus;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Region;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $kepalaGudang;
    protected User $warehouseStaff;
    protected User $driver1;
    protected User $driver2;
    protected User $supplier1;
    protected User $supplier2;
    protected User $customer;
    protected Region $region1;
    protected Region $region2;
    protected Service $serviceReguler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kepalaGudang = User::factory()->create(['role' => UserRole::KEPALA_GUDANG]);
        $this->warehouseStaff = User::factory()->create(['role' => UserRole::WAREHOUSE_STAFF]);
        $this->driver1 = User::factory()->create(['role' => UserRole::DRIVER]);
        $this->driver2 = User::factory()->create(['role' => UserRole::DRIVER]);
        $this->supplier1 = User::factory()->create(['role' => UserRole::SUPPLIER]);
        $this->supplier2 = User::factory()->create(['role' => UserRole::SUPPLIER]);
        $this->customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->region1 = Region::create(['province_name' => 'Sumut', 'city_name' => 'Medan', 'zone_code' => 'MEDAN_KOTA']);
        $this->region2 = Region::create(['province_name' => 'Sumut', 'city_name' => 'Binjai', 'zone_code' => 'BINJAI']);

        $this->serviceReguler = Service::create([
            'code' => 'REG',
            'name' => 'Layanan Reguler',
            'service_type' => 'regular',
            'active' => true,
        ]);
    }

    public function test_supplier_hanya_melihat_shipment_miliknya(): void
    {
        $shipment1 = Shipment::create([
            'tracking_number' => 'AB-20261106-SUP001',
            'supplier_id' => $this->supplier1->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->region1->id,
            'destination_region_id' => $this->region2->id,
            'item_name' => 'Barang Supplier 1',
            'weight' => 5.0,
            'shipping_cost' => 50000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::MENUNGGU_PICKUP,
            'requested_at' => now(),
        ]);

        $shipment2 = Shipment::create([
            'tracking_number' => 'AB-20261106-SUP002',
            'supplier_id' => $this->supplier2->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->region1->id,
            'destination_region_id' => $this->region2->id,
            'item_name' => 'Barang Supplier 2',
            'weight' => 10.0,
            'shipping_cost' => 100000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::MENUNGGU_PICKUP,
            'requested_at' => now(),
        ]);

        // Supplier 1 accesses own shipment -> 200
        $responseOwn = $this->actingAs($this->supplier1, 'sanctum')
            ->getJson("/api/v1/supplier/shipments/{$shipment1->id}");
        $responseOwn->assertStatus(200);

        // Supplier 1 accesses shipment belonging to Supplier 2 -> 403
        $responseOther = $this->actingAs($this->supplier1, 'sanctum')
            ->getJson("/api/v1/supplier/shipments/{$shipment2->id}");
        $responseOther->assertStatus(403)
            ->assertJson([
                'success' => false,
                'code' => 'FORBIDDEN',
            ]);
    }

    public function test_kepala_gudang_dapat_mengelola_master(): void
    {
        // Create vehicle as Kepala Gudang
        $responseVehicle = $this->actingAs($this->kepalaGudang, 'sanctum')
            ->postJson('/api/v1/admin/vehicles', [
                'code' => 'TRK-99',
                'plate_number' => 'BK 9999 AB',
                'vehicle_type' => 'CDD Long',
                'max_weight' => 5000,
                'max_volume' => 20,
                'service_zone' => 'MEDAN_KOTA',
            ]);

        $responseVehicle->assertStatus(201)
            ->assertJson(['success' => true]);

        // Non-admin (Supplier) trying to access admin endpoint -> 403
        $responseForbidden = $this->actingAs($this->supplier1, 'sanctum')
            ->getJson('/api/v1/admin/users');

        $responseForbidden->assertStatus(403);
    }

    public function test_warehouse_staff_dapat_mengelola_manifest(): void
    {
        $vehicle = Vehicle::create([
            'code' => 'TRK-50',
            'plate_number' => 'BK 5050 AB',
            'vehicle_type' => 'CDE Box',
            'max_weight' => 2000.0,
            'status' => VehicleStatus::TERSEDIA,
        ]);

        $responseManifest = $this->actingAs($this->warehouseStaff, 'sanctum')
            ->postJson('/api/v1/warehouse/manifests', [
                'vehicle_id' => $vehicle->id,
                'driver_id' => $this->driver1->id,
                'destination_zone' => 'MEDAN_KOTA',
            ]);

        $responseManifest->assertStatus(201)
            ->assertJson(['success' => true]);
    }

    public function test_driver_hanya_dapat_melihat_dan_mengubah_assignment_miliknya(): void
    {
        $vehicle = Vehicle::create([
            'code' => 'TRK-51',
            'plate_number' => 'BK 5151 AB',
            'vehicle_type' => 'Blind Van',
            'max_weight' => 800.0,
            'status' => VehicleStatus::TERSEDIA,
        ]);

        $manifestDriver1 = Manifest::create([
            'manifest_number' => 'MNF-TEST-D1',
            'vehicle_id' => $vehicle->id,
            'driver_id' => $this->driver1->id,
            'destination_zone' => 'MEDAN_KOTA',
            'status' => ManifestStatus::DALAM_PERJALANAN,
            'total_weight' => 20.0,
        ]);

        $shipment = Shipment::create([
            'tracking_number' => 'AB-DRIVER-001',
            'supplier_id' => $this->supplier1->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->region1->id,
            'destination_region_id' => $this->region2->id,
            'item_name' => 'Paket Elektronik',
            'weight' => 20.0,
            'shipping_cost' => 80000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::DIJADWALKAN,
            'requested_at' => now(),
        ]);

        ManifestItem::create([
            'manifest_id' => $manifestDriver1->id,
            'shipment_id' => $shipment->id,
            'priority_order' => 1,
            'weight' => 20.0,
        ]);

        // Driver 1 sees own assignment
        $responseD1 = $this->actingAs($this->driver1, 'sanctum')
            ->getJson("/api/v1/driver/assignments/{$manifestDriver1->id}");
        $responseD1->assertStatus(200);

        // Driver 2 trying to access Driver 1's assignment -> 403
        $responseD2 = $this->actingAs($this->driver2, 'sanctum')
            ->getJson("/api/v1/driver/assignments/{$manifestDriver1->id}");
        $responseD2->assertStatus(403);

        // Driver 1 updates status to dalam_pengiriman -> 200
        $responseStatus = $this->actingAs($this->driver1, 'sanctum')
            ->postJson("/api/v1/driver/shipments/{$shipment->id}/status", [
                'status' => 'dalam_pengiriman',
                'note' => 'Kurir membawa paket menuju alamat penerima',
            ]);
        $responseStatus->assertStatus(200);
        $this->assertEquals(ShipmentStatus::DALAM_PENGIRIMAN, $shipment->fresh()->current_status);
    }
}
