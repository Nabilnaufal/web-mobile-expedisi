<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Billing;
use App\Models\InternalTariff;
use App\Models\Region;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $supplier;
    protected User $customer;
    protected User $staff;
    protected User $driver;
    protected User $kepalaGudang;
    protected Region $originRegion;
    protected Region $destRegion;
    protected Service $serviceReguler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->supplier = User::factory()->create(['role' => UserRole::SUPPLIER]);
        $this->customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $this->staff = User::factory()->create(['role' => UserRole::WAREHOUSE_STAFF]);
        $this->driver = User::factory()->create(['role' => UserRole::DRIVER]);
        $this->kepalaGudang = User::factory()->create(['role' => UserRole::KEPALA_GUDANG]);

        $this->originRegion = Region::create(['province_name' => 'Sumut', 'city_name' => 'Medan', 'zone_code' => 'MEDAN_KOTA']);
        $this->destRegion = Region::create(['province_name' => 'Sumut', 'city_name' => 'Deli Serdang', 'zone_code' => 'DELI_SERDANG']);

        $this->serviceReguler = Service::create([
            'code' => 'REG',
            'name' => 'Layanan Reguler',
            'service_type' => 'regular',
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
    }

    public function test_shipment_resi_dan_billing_otomatis_dibuat(): void
    {
        $response = $this->actingAs($this->supplier, 'sanctum')
            ->postJson('/api/v1/supplier/shipments', [
                'service_id' => $this->serviceReguler->id,
                'origin_region_id' => $this->originRegion->id,
                'destination_region_id' => $this->destRegion->id,
                'customer_id' => $this->customer->id,
                'pickup_address' => 'Jl. Willem Iskandar, Medan Estate',
                'pickup_latitude' => 3.5947000,
                'pickup_longitude' => 98.7144000,
                'item_name' => 'Kamera Mirrorless',
                'quantity' => 1,
                'weight' => 2.5,
                'length' => 20,
                'width' => 15,
                'height' => 15,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Permintaan pengiriman berhasil dibuat',
            ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data['tracking_number']);
        $this->assertStringStartsWith('AB-', $data['tracking_number']);
        $this->assertEquals(ShipmentStatus::MENUNGGU_PICKUP->value, $data['current_status']);

        // Check billing was automatically generated
        $this->assertDatabaseHas('billings', [
            'shipment_id' => $data['id'],
            'supplier_id' => $this->supplier->id,
            'status' => BillingStatus::UNPAID->value,
        ]);

        $billing = Billing::where('shipment_id', $data['id'])->first();
        $this->assertStringStartsWith('INV-', $billing->invoice_number);

        // Check initial tracking history
        $this->assertDatabaseHas('shipment_status_histories', [
            'shipment_id' => $data['id'],
            'new_status' => ShipmentStatus::MENUNGGU_PICKUP->value,
        ]);
    }

    public function test_transisi_status_ilegal_ditolak_dengan_http_409(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'AB-ILLEGAL-01',
            'supplier_id' => $this->supplier->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'item_name' => 'Buku Ensiklopedia',
            'weight' => 5.0,
            'shipping_cost' => 45000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::MENUNGGU_PICKUP, // Still awaiting pickup
            'requested_at' => now(),
        ]);

        $statusService = app(ShipmentStatusService::class);

        // Cannot jump directly from menunggu_pickup to dalam_pengiriman or diterima
        $this->expectException(\App\Exceptions\IllegalStatusTransitionException::class);
        $statusService->transition($shipment, ShipmentStatus::DITERIMA, $this->staff);
    }

    public function test_customer_dapat_mengonfirmasi_penerimaan_saat_dalam_pengiriman(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'AB-CONFIRM-RECEIPT',
            'supplier_id' => $this->supplier->id,
            'customer_id' => $this->customer->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'item_name' => 'Baju Kemeja Batik',
            'weight' => 1.0,
            'shipping_cost' => 20000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::DALAM_PENGIRIMAN,
            'requested_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->customer, 'sanctum')
            ->postJson("/api/v1/customer/tracking/{$shipment->tracking_number}/confirm-receipt", [
                'note' => 'Paket diterima oleh Pak Satpam dalam kondisi baik',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Penerimaan barang berhasil dikonfirmasi',
            ]);

        $this->assertEquals(ShipmentStatus::DITERIMA, $shipment->fresh()->current_status);
        $this->assertNotNull($shipment->fresh()->delivered_at);
    }

    public function test_kepala_gudang_dapat_mengonfirmasi_pembayaran_billing(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'AB-BILLING-TEST',
            'supplier_id' => $this->supplier->id,
            'service_id' => $this->serviceReguler->id,
            'origin_region_id' => $this->originRegion->id,
            'destination_region_id' => $this->destRegion->id,
            'item_name' => 'Kain Songket',
            'weight' => 2.0,
            'shipping_cost' => 35000.0,
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::MENUNGGU_PICKUP,
            'requested_at' => now(),
        ]);

        $billing = Billing::create([
            'invoice_number' => 'INV-BILLING-TEST',
            'shipment_id' => $shipment->id,
            'supplier_id' => $this->supplier->id,
            'amount' => 35000.0,
            'status' => BillingStatus::UNPAID,
        ]);

        $response = $this->actingAs($this->kepalaGudang, 'sanctum')
            ->patchJson("/api/v1/admin/billings/{$billing->id}/confirm-payment", [
                'payment_reference' => 'TRF-BCA-889921',
                'notes' => 'Transfer bank telah diverifikasi di mutasi rekening',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Pembayaran berhasil dikonfirmasi',
            ]);

        $freshBilling = $billing->fresh();
        $this->assertEquals(BillingStatus::PAID, $freshBilling->status);
        $this->assertEquals($this->kepalaGudang->id, $freshBilling->confirmed_by);
        $this->assertNotNull($freshBilling->paid_at);
    }
}
