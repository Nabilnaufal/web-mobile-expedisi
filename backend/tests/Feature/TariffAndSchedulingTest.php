<?php

namespace Tests\Feature;

use App\Enums\ManifestStatus;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Enums\VerificationStatus;
use App\Models\InternalTariff;
use App\Models\Manifest;
use App\Models\Region;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\GreedySchedulingService;
use App\Services\PriorityScoringService;
use App\Services\TariffCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TariffAndSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected User $staff;
    protected User $driver;
    protected User $supplier;
    protected Region $originRegion;
    protected Region $destRegion;
    protected Service $serviceReguler;
    protected Service $serviceTrucking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::factory()->create(['role' => UserRole::WAREHOUSE_STAFF]);
        $this->driver = User::factory()->create(['role' => UserRole::DRIVER]);
        $this->supplier = User::factory()->create(['role' => UserRole::SUPPLIER]);

        $this->originRegion = Region::create([
            'province_name' => 'Sumut',
            'city_name' => 'Medan',
            'external_provider_id' => '278',
            'zone_code' => 'MEDAN_KOTA',
        ]);

        $this->destRegion = Region::create([
            'province_name' => 'Sumut',
            'city_name' => 'Binjai',
            'external_provider_id' => '54',
            'zone_code' => 'BINJAI',
        ]);

        $this->serviceReguler = Service::create([
            'code' => 'REG',
            'name' => 'Layanan Reguler',
            'service_type' => 'regular',
            'active' => true,
        ]);

        $this->serviceTrucking = Service::create([
            'code' => 'TRK',
            'name' => 'Layanan Trucking',
            'service_type' => 'cargo',
            'active' => true,
        ]);

        InternalTariff::create([
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'minimum_charge' => 15000.0,
            'rate_per_kg' => 9000.0,
            'active' => true,
        ]);

        InternalTariff::create([
            'service_id' => $this->serviceTrucking->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'minimum_charge' => 150000.0,
            'rate_per_kg' => 3500.0,
            'minimum_weight' => 50.0,
            'active' => true,
        ]);
    }

    public function test_trucking_menggunakan_tarif_internal(): void
    {
        $tariffService = app(TariffCalculationService::class);

        $quote = $tariffService->calculateQuote([
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'service_id' => $this->serviceTrucking->id,
            'weight' => 100.0,
        ], $this->supplier->id);

        $this->assertEquals('internal', $quote->provider_source);
        $this->assertFalse($quote->fallback_used);
        $this->assertEquals(350000.0, (float) $quote->final_amount);
    }

    public function test_fallback_tarif_internal_berjalan_jika_provider_eksternal_offline(): void
    {
        $response = $this->postJson('/api/v1/public/tariffs/quote', [
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'service_id' => $this->serviceReguler->id,
            'weight' => 3.0,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertNotNull($response->json('data.shipping_cost'));
        $this->assertGreaterThan(0, $response->json('data.shipping_cost'));
    }

    public function test_priority_score_berhasil_dihitung(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'AB-PRIORITY-01',
            'supplier_id' => $this->supplier->id,
            'service_id' => $this->serviceTrucking->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'item_name' => 'Bahan Baku Tekstil',
            'weight' => 120.0,
            'shipping_cost' => 450000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::DALAM_PERSIAPAN,
            'requested_at' => now()->subHours(36),
        ]);

        $scoringService = app(PriorityScoringService::class);
        $breakdown = $scoringService->calculate($shipment);

        $this->assertArrayHasKey('service_score', $breakdown);
        $this->assertArrayHasKey('urgency_score', $breakdown);
        $this->assertArrayHasKey('waiting_score', $breakdown);
        $this->assertArrayHasKey('weight_volume_score', $breakdown);
        $this->assertArrayHasKey('total', $breakdown);
        $this->assertGreaterThan(50, $breakdown['total']);

        $this->assertEquals($breakdown['total'], $shipment->fresh()->priority_score);
    }

    public function test_greedy_algorithm_berhasil_memilih_truk_dan_menandai_unallocated(): void
    {
        // Create 2 vehicles with distinct capacities
        $smallTruck = Vehicle::create([
            'code' => 'TRK-SMALL',
            'plate_number' => 'BK 1010 AB',
            'vehicle_type' => 'Blind Van',
            'max_weight' => 50.0, // Small capacity: 50kg
            'service_zone' => 'BINJAI',
            'status' => VehicleStatus::TERSEDIA,
        ]);

        // Create 1 package fitting small truck (40kg)
        $shipmentFit = Shipment::create([
            'tracking_number' => 'AB-GREEDY-FIT',
            'supplier_id' => $this->supplier->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id, // Binjai
            'item_name' => 'Paket Muat',
            'weight' => 40.0,
            'shipping_cost' => 100000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::DALAM_PERSIAPAN,
            'requested_at' => now(),
        ]);

        // Create 1 package exceeding remaining capacity (80kg)
        $shipmentUnfit = Shipment::create([
            'tracking_number' => 'AB-GREEDY-UNFIT',
            'supplier_id' => $this->supplier->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id, // Binjai
            'item_name' => 'Paket Terlalu Berat',
            'weight' => 80.0,
            'shipping_cost' => 200000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::DALAM_PERSIAPAN,
            'requested_at' => now(),
        ]);

        $greedyService = app(GreedySchedulingService::class);
        $result = $greedyService->optimize('BINJAI');

        $this->assertEquals(2, $result['total_shipments_evaluated']);
        $this->assertEquals(1, $result['total_allocated']);
        $this->assertEquals(1, $result['total_unallocated']);

        // Check unallocated package
        $this->assertEquals('AB-GREEDY-UNFIT', $result['daftar_paket_belum_teralokasi'][0]['tracking_number']);
        $this->assertEquals('menunggu_penjadwalan', $result['daftar_paket_belum_teralokasi'][0]['status']);
    }

    public function test_manifest_lifecycle_tambah_item_verifikasi_dan_siap_berangkat(): void
    {
        $vehicle = Vehicle::create([
            'code' => 'TRK-MANIF',
            'plate_number' => 'BK 2020 AB',
            'vehicle_type' => 'CDE Box',
            'max_weight' => 1000.0,
            'service_zone' => 'BINJAI',
            'status' => VehicleStatus::TERSEDIA,
        ]);

        $shipment = Shipment::create([
            'tracking_number' => 'AB-VERIF-01',
            'supplier_id' => $this->supplier->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'item_name' => 'Perangkat Elektronik',
            'weight' => 25.0,
            'shipping_cost' => 75000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::DALAM_PERSIAPAN,
            'requested_at' => now(),
        ]);

        // 1. Create Manifest
        $resCreate = $this->actingAs($this->staff, 'sanctum')
            ->postJson('/api/v1/warehouse/manifests', [
                'vehicle_id' => $vehicle->id,
                'driver_id' => $this->driver->id,
                'destination_zone' => 'BINJAI',
                'shipment_ids' => [$shipment->id],
            ]);

        $resCreate->assertStatus(201);
        $manifestId = $resCreate->json('data.id');
        $manifest = Manifest::find($manifestId);
        $item = $manifest->items()->first();

        // Shipment status transitioned to dijadwalkan
        $this->assertEquals(ShipmentStatus::DIJADWALKAN, $shipment->fresh()->current_status);

        // 2. Verify Item
        $resVerify = $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/v1/warehouse/manifests/{$manifest->id}/verify", [
                'item_id' => $item->id,
                'is_verified' => true,
                'note' => 'Barcode resi terverifikasi utuh',
            ]);
        $resVerify->assertStatus(200);
        $this->assertEquals(VerificationStatus::VERIFIED, $item->fresh()->verification_status);

        // 3. Mark Ready For Departure
        $resReady = $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/v1/warehouse/manifests/{$manifest->id}/ready");

        $resReady->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Manifest berhasil ditandai siap berangkat',
            ]);

        $this->assertEquals(ManifestStatus::SIAP_BERANGKAT, $manifest->fresh()->status);
    }
}
