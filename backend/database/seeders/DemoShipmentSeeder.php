<?php

namespace Database\Seeders;

use App\Enums\BillingStatus;
use App\Enums\ManifestStatus;
use App\Enums\ShipmentStatus;
use App\Enums\VerificationStatus;
use App\Models\Billing;
use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Region;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PriorityScoringService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $scoringService = app(PriorityScoringService::class);

        $serviceReguler = Service::where('code', 'REG')->first();
        $serviceEkonomi = Service::where('code', 'EKO')->first();

        $regionMMTC = Region::where('zone_code', 'MMTC')->first() ?: Region::where('external_provider_id', '3556')->first();
        $regionMedan = Region::where('zone_code', 'MEDAN_KOTA')->first();
        $regionDeliSerdang = Region::where('zone_code', 'DELI_SERDANG')->first();
        $regionBinjai = Region::where('zone_code', 'BINJAI')->first();
        $regionBelawan = Region::where('zone_code', 'BELAWAN')->first();

        $supplier1 = User::where('email', 'supplier1@antarbarang.com')->first();
        $supplier2 = User::where('email', 'supplier2@antarbarang.com')->first();
        $customer1 = User::where('email', 'customer1@antarbarang.com')->first();
        $customer2 = User::where('email', 'customer2@antarbarang.com')->first();
        $customer3 = User::where('email', 'customer3@antarbarang.com')->first();
        $staff1 = User::where('email', 'staff1@antarbarang.com')->first();
        $driver1 = User::where('email', 'driver1@antarbarang.com')->first();
        $driver2 = User::where('email', 'driver2@antarbarang.com')->first();
        $kepalaGudang = User::where('email', 'kepalagudang@antarbarang.com')->first();

        $createdVehicles = Vehicle::orderBy('id')->get();

        $shipmentsData = [
            ['name' => 'Sparepart Mesin Pabrik', 'weight' => 45.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::MENUNGGU_PICKUP],
            ['name' => 'Karton Kemasan Makanan', 'weight' => 15.0, 'service' => $serviceEkonomi, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::MENUNGGU_PICKUP],
            ['name' => 'Peralatan Bengkel', 'weight' => 35.0, 'service' => $serviceReguler, 'dest' => $regionBinjai, 'status' => ShipmentStatus::MENUNGGU_PICKUP],
            ['name' => 'Tekstil Gulungan', 'weight' => 40.0, 'service' => $serviceEkonomi, 'dest' => $regionBelawan, 'status' => ShipmentStatus::DITERIMA_DI_GUDANG],
            ['name' => 'Obat-obatan Herbal', 'weight' => 10.0, 'service' => $serviceReguler, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DITERIMA_DI_GUDANG],
            ['name' => 'Bibit Tanaman Hias', 'weight' => 25.0, 'service' => $serviceEkonomi, 'dest' => $regionMedan, 'status' => ShipmentStatus::DITERIMA_DI_GUDANG],
            ['name' => 'Buku Cetak Pendidikan', 'weight' => 60.0, 'service' => $serviceReguler, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::DALAM_SORTIR],
            ['name' => 'Komponen Komputer', 'weight' => 8.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_SORTIR],
            ['name' => 'Kabel Listrik Industri', 'weight' => 30.0, 'service' => $serviceReguler, 'dest' => $regionBinjai, 'status' => ShipmentStatus::DALAM_SORTIR],
            ['name' => 'Peralatan Sanitasi & Pipa', 'weight' => 70.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Bahan Baku Kimia Non-B3', 'weight' => 85.0, 'service' => $serviceEkonomi, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Biji Kopi Arabika Mandailing', 'weight' => 120.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Keramik Lantai Rumah (Kapasitas Penuh Pickup)', 'weight' => 800.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Paket Unallocated Extra Zone', 'weight' => 1100.0, 'service' => $serviceEkonomi, 'dest' => $regionBelawan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Panel Surya Solar Cell', 'weight' => 45.0, 'service' => $serviceReguler, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DIJADWALKAN],
            ['name' => 'Mesin Pompa Air Submersible', 'weight' => 40.0, 'service' => $serviceReguler, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DIJADWALKAN],
            ['name' => 'Perlengkapan Kantor', 'weight' => 20.0, 'service' => $serviceEkonomi, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DIJADWALKAN],
            ['name' => 'Monitor LED Komputer', 'weight' => 18.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PENGIRIMAN],
            ['name' => 'Server Rack Mount 4U', 'weight' => 35.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PENGIRIMAN],
            ['name' => 'Switch Networking Cisco', 'weight' => 12.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PENGIRIMAN],
            ['name' => 'Paket Dokumen Tender Kontrak', 'weight' => 3.5, 'service' => $serviceReguler, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::GAGAL_ANTAR],
            ['name' => 'Pakaian Seragam Kerja', 'weight' => 30.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DITERIMA],
            ['name' => 'Perabotan Meja Kayu Jati', 'weight' => 45.0, 'service' => $serviceReguler, 'dest' => $regionBinjai, 'status' => ShipmentStatus::DITERIMA],
            ['name' => 'Susu Formula Anak', 'weight' => 22.0, 'service' => $serviceEkonomi, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::DITERIMA],
            ['name' => 'Barang Retur Dibatalkan Pengirim', 'weight' => 5.0, 'service' => $serviceEkonomi, 'dest' => $regionBelawan, 'status' => ShipmentStatus::DIBATALKAN],
        ];

        $seq = 100;
        foreach ($shipmentsData as $s) {
            $seq++;
            $trackingNum = 'AB-' . date('Ymd') . '-' . str_pad($seq, 5, '0', STR_PAD_LEFT);
            $ratePerKg = ($s['service']->code === 'EKO') ? 8500.0 : 10000.0;
            $cost = max(10000.0, round($s['weight'] * $ratePerKg, 2));

            // Koordinat simulasi realistis sekitar Medan Estate MMTC & Medan Kota
            $pickupLat = 3.6067 + (rand(-15, 15) / 1000.0);
            $pickupLng = 98.7186 + (rand(-15, 15) / 1000.0);
            $deliveryLat = 3.5850 + (rand(-30, 30) / 1000.0);
            $deliveryLng = 98.6750 + (rand(-30, 30) / 1000.0);

            $shipment = Shipment::create([
                'tracking_number' => $trackingNum,
                'supplier_id' => ($seq % 2 === 0) ? $supplier1->id : $supplier2->id,
                'sender_name' => ($seq % 2 === 0) ? $supplier1->name : $supplier2->name,
                'sender_phone' => ($seq % 2 === 0) ? $supplier1->phone : $supplier2->phone,
                'customer_id' => ($seq % 3 === 0) ? $customer1->id : (($seq % 3 === 1) ? $customer2->id : $customer3->id),
                'service_id' => $s['service']->id,
                'origin_region_id' => $regionMMTC->id,
                'destination_region_id' => $s['dest']->id,
                'pickup_address' => 'Jl. Willem Iskandar No. ' . rand(10, 99) . ', Komplek MMTC',
                'pickup_latitude' => $pickupLat,
                'pickup_longitude' => $pickupLng,
                'delivery_address' => 'Jl. Katamso No. ' . rand(10, 150) . ', ' . ($s['dest']->district_name ?? 'Medan Kota'),
                'delivery_latitude' => $deliveryLat,
                'delivery_longitude' => $deliveryLng,
                'recipient_name' => 'Bapak ' . (($seq % 2 === 0) ? 'Rudi' : 'Hadi') . ' Santoso',
                'recipient_phone' => '0821' . rand(10000000, 99999999),
                'item_name' => $s['name'],
                'quantity' => 1,
                'weight' => $s['weight'],
                'length' => 40.0,
                'width' => 30.0,
                'height' => 30.0,
                'volume_weight' => 9.0,
                'shipping_cost' => $cost,
                'tariff_source' => 'rajaongkir',
                'current_status' => $s['status'],
                'requested_at' => $now->copy()->subHours(rand(12, 72)),
                'received_at' => in_array($s['status'], [
                    ShipmentStatus::DITERIMA_DI_GUDANG,
                    ShipmentStatus::DALAM_SORTIR,
                    ShipmentStatus::DALAM_PERSIAPAN,
                    ShipmentStatus::DIJADWALKAN,
                    ShipmentStatus::DALAM_PENGIRIMAN,
                    ShipmentStatus::DITERIMA,
                    ShipmentStatus::GAGAL_ANTAR,
                ]) ? $now->copy()->subHours(rand(6, 48)) : null,
                'scheduled_at' => in_array($s['status'], [
                    ShipmentStatus::DIJADWALKAN,
                    ShipmentStatus::DALAM_PENGIRIMAN,
                    ShipmentStatus::DITERIMA,
                ]) ? $now->copy()->subHours(rand(2, 24)) : null,
                'delivered_at' => ($s['status'] === ShipmentStatus::DITERIMA) ? $now->copy()->subHours(1) : null,
                'failed_delivery_reason' => ($s['status'] === ShipmentStatus::GAGAL_ANTAR) ? 'Penerima tidak berada di tempat dan rumah terkunci' : null,
                'failed_delivery_note' => ($s['status'] === ShipmentStatus::GAGAL_ANTAR) ? 'Kurir telah mencoba menghubungi nomor HP penerima 3x tanpa respons.' : null,
            ]);

            ShipmentStatusHistory::create([
                'shipment_id' => $shipment->id,
                'user_id' => $shipment->supplier_id,
                'old_status' => null,
                'new_status' => ShipmentStatus::MENUNGGU_PICKUP,
                'note' => 'Permintaan pengiriman dibuat oleh supplier',
                'source' => 'web',
                'changed_at' => $shipment->requested_at,
            ]);

            if ($shipment->received_at) {
                ShipmentStatusHistory::create([
                    'shipment_id' => $shipment->id,
                    'user_id' => $staff1->id,
                    'old_status' => ShipmentStatus::MENUNGGU_PICKUP,
                    'new_status' => ShipmentStatus::DITERIMA_DI_GUDANG,
                    'note' => 'Paket diterima di Hub Pusat PT. Antar Barang',
                    'source' => 'web',
                    'changed_at' => $shipment->received_at,
                ]);
            }

            if ($s['status'] === ShipmentStatus::GAGAL_ANTAR) {
                ShipmentStatusHistory::create([
                    'shipment_id' => $shipment->id,
                    'user_id' => $driver1->id,
                    'old_status' => ShipmentStatus::DALAM_PENGIRIMAN,
                    'new_status' => ShipmentStatus::GAGAL_ANTAR,
                    'note' => 'Gagal Antar: Penerima tidak berada di tempat',
                    'source' => 'mobile',
                    'changed_at' => $now->copy()->subHours(2),
                ]);
            }

            Billing::create([
                'invoice_number' => 'INV-' . date('Ymd') . '-' . str_pad($seq, 5, '0', STR_PAD_LEFT),
                'shipment_id' => $shipment->id,
                'supplier_id' => $shipment->supplier_id,
                'amount' => $cost,
                'status' => ($s['status'] === ShipmentStatus::DITERIMA) ? BillingStatus::PAID : BillingStatus::UNPAID,
                'payment_reference' => ($s['status'] === ShipmentStatus::DITERIMA) ? 'TRF-' . Str::random(8) : null,
                'paid_at' => ($s['status'] === ShipmentStatus::DITERIMA) ? $now->copy()->subDays(1) : null,
                'confirmed_by' => ($s['status'] === ShipmentStatus::DITERIMA) ? $kepalaGudang->id : null,
                'due_at' => $now->copy()->addDays(7),
                'notes' => "Invoice pengiriman {$shipment->tracking_number}",
            ]);

            $scoringService->calculate($shipment);
        }

        if (isset($createdVehicles[0])) {
            $activeManifest = Manifest::create([
                'manifest_number' => 'MNF-' . date('Ymd') . '-000101',
                'vehicle_id' => $createdVehicles[0]->id,
                'driver_id' => $driver1->id,
                'destination_zone' => 'MEDAN_KOTA',
                'planned_departure_at' => $now->copy()->subHours(3),
                'actual_departure_at' => $now->copy()->subHours(2),
                'status' => ManifestStatus::DALAM_PERJALANAN,
                'priority_algorithm' => 'greedy',
                'total_weight' => 95.00,
                'total_volume' => 1.20,
                'package_count' => 3,
            ]);

            $inTransitShipments = Shipment::where('current_status', ShipmentStatus::DALAM_PENGIRIMAN->value)->get();
            foreach ($inTransitShipments as $idx => $shipment) {
                ManifestItem::create([
                    'manifest_id' => $activeManifest->id,
                    'shipment_id' => $shipment->id,
                    'priority_order' => $idx + 1,
                    'weight' => $shipment->weight,
                    'volume' => $shipment->volume_weight,
                    'verification_status' => VerificationStatus::VERIFIED,
                    'loaded_at' => $now->copy()->subHours(3),
                ]);
            }
        }

        if (isset($createdVehicles[3])) {
            Manifest::create([
                'manifest_number' => 'MNF-' . date('Ymd') . '-000999',
                'vehicle_id' => $createdVehicles[3]->id,
                'driver_id' => $driver2->id,
                'destination_zone' => 'BELAWAN',
                'planned_departure_at' => $now->copy()->addHours(2),
                'status' => ManifestStatus::SIAP_BERANGKAT,
                'priority_algorithm' => 'greedy',
                'total_weight' => 800.00,
                'total_volume' => 3.90,
                'package_count' => 1,
            ]);
        }
    }
}
