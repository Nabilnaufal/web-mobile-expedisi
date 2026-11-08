<?php

namespace Database\Seeders;

use App\Enums\BillingStatus;
use App\Enums\ManifestStatus;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Enums\VerificationStatus;
use App\Models\Billing;
use App\Models\CustomerProfile;
use App\Models\DriverProfile;
use App\Models\InternalTariff;
use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Region;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PriorityScoringService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $scoringService = app(PriorityScoringService::class);

        // ==================== 1. REGIONS ====================
        $sumut = Region::create([
            'province_name' => 'Sumatera Utara',
            'city_name' => null,
            'district_name' => null,
            'external_provider_id' => '34', // Sumut in RajaOngkir
            'zone_code' => 'SUMUT',
            'route_corridor' => 'SUMATERA_UTARA',
            'route_sequence' => 0,
            'is_active' => true,
        ]);

        $regionMedan = Region::create([
            'parent_id' => $sumut->id,
            'province_name' => 'Sumatera Utara',
            'city_name' => 'Kota Medan',
            'district_name' => 'Medan Kota',
            'village_name' => 'Pasar Merah',
            'external_provider_id' => '278', // Medan in RajaOngkir
            'zone_code' => 'MEDAN_KOTA',
            'route_corridor' => 'SUMATERA_UTARA',
            'route_sequence' => 1,
            'is_active' => true,
        ]);

        $regionDeliSerdang = Region::create([
            'parent_id' => $sumut->id,
            'province_name' => 'Sumatera Utara',
            'city_name' => 'Kabupaten Deli Serdang',
            'district_name' => 'Lubuk Pakam',
            'village_name' => 'Tanjung Garbus',
            'external_provider_id' => '104', // Deli Serdang
            'zone_code' => 'DELI_SERDANG',
            'route_corridor' => 'SUMATERA_UTARA',
            'route_sequence' => 2,
            'is_active' => true,
        ]);

        $regionBinjai = Region::create([
            'parent_id' => $sumut->id,
            'province_name' => 'Sumatera Utara',
            'city_name' => 'Kota Binjai',
            'district_name' => 'Binjai Kota',
            'village_name' => 'Setia',
            'external_provider_id' => '54', // Binjai
            'zone_code' => 'BINJAI',
            'route_corridor' => 'SUMATERA_UTARA',
            'route_sequence' => 3,
            'is_active' => true,
        ]);

        $regionBelawan = Region::create([
            'parent_id' => $sumut->id,
            'province_name' => 'Sumatera Utara',
            'city_name' => 'Kota Medan',
            'district_name' => 'Medan Belawan',
            'village_name' => 'Belawan I',
            'external_provider_id' => '278',
            'zone_code' => 'BELAWAN',
            'route_corridor' => 'SUMATERA_UTARA',
            'route_sequence' => 4,
            'is_active' => true,
        ]);

        $regionMMTC = Region::create([
            'parent_id' => $sumut->id,
            'province_name' => 'Sumatera Utara',
            'city_name' => 'Kabupaten Deli Serdang',
            'district_name' => 'Percut Sei Tuan',
            'village_name' => 'Medan Estate / Komplek MMTC',
            'external_provider_id' => '104',
            'zone_code' => 'MMTC',
            'route_corridor' => 'SUMATERA_UTARA',
            'route_sequence' => 0,
            'is_active' => true,
        ]);

        // ==================== 2. SERVICES ====================
        $serviceEkonomi = Service::create([
            'code' => 'EKO',
            'name' => 'Layanan Ekonomi',
            'service_type' => 'economy',
            'description' => 'Layanan hemat untuk paket non-urgent dengan tarif ekonomis.',
            'estimated_days' => '3-5 hari',
            'active' => true,
        ]);

        $serviceReguler = Service::create([
            'code' => 'REG',
            'name' => 'Layanan Reguler',
            'service_type' => 'regular',
            'description' => 'Layanan standar andal untuk pengiriman barang harian.',
            'estimated_days' => '1-2 hari',
            'active' => true,
        ]);

        $serviceTrucking = Service::create([
            'code' => 'TRK',
            'name' => 'Layanan Trucking',
            'service_type' => 'cargo',
            'description' => 'Pengiriman armada truk penuh (FTL/LTL) kapasitas besar khusus bisnis.',
            'estimated_days' => '1-3 hari',
            'active' => true,
        ]);

        // ==================== 3. INTERNAL TARIFFS ====================
        $allRegions = [$regionMedan, $regionDeliSerdang, $regionBinjai, $regionBelawan, $regionMMTC];

        foreach ($allRegions as $dest) {
            // Ekonomi
            InternalTariff::create([
                'service_id' => $serviceEkonomi->id,
                'origin_region_id' => $regionMedan->id,
                'destination_region_id' => $dest->id,
                'destination_zone' => $dest->zone_code,
                'minimum_charge' => 10000.00,
                'rate_per_kg' => 6000.00,
                'rate_per_volume' => 7000.00,
                'minimum_weight' => 1.00,
                'volume_divisor' => 4000,
                'surcharge' => 0.00,
                'effective_from' => $now->copy()->subMonths(1),
                'active' => true,
            ]);

            // Reguler
            InternalTariff::create([
                'service_id' => $serviceReguler->id,
                'origin_region_id' => $regionMedan->id,
                'destination_region_id' => $dest->id,
                'destination_zone' => $dest->zone_code,
                'minimum_charge' => 15000.00,
                'rate_per_kg' => 9000.00,
                'rate_per_volume' => 10000.00,
                'minimum_weight' => 1.00,
                'volume_divisor' => 4000,
                'surcharge' => 1000.00,
                'effective_from' => $now->copy()->subMonths(1),
                'active' => true,
            ]);

            // Trucking
            InternalTariff::create([
                'service_id' => $serviceTrucking->id,
                'origin_region_id' => $regionMedan->id,
                'destination_region_id' => $dest->id,
                'destination_zone' => $dest->zone_code,
                'minimum_charge' => 150000.00,
                'rate_per_kg' => 3500.00,
                'rate_per_volume' => 4000.00,
                'minimum_weight' => 50.00,
                'volume_divisor' => 4000,
                'surcharge' => 25000.00,
                'effective_from' => $now->copy()->subMonths(1),
                'active' => true,
            ]);
        }

        // ==================== 4. USERS (Exactly 5 Roles) ====================
        // 1 Kepala Gudang
        $kepalaGudang = User::create([
            'name' => 'Pak Hendra Kepala Gudang',
            'email' => 'kepalagudang@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::KEPALA_GUDANG,
            'phone' => '08116001001',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);

        // 2 Warehouse Staff
        $staff1 = User::create([
            'name' => 'Agus Warehouse Staff Hub',
            'email' => 'staff1@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::WAREHOUSE_STAFF,
            'phone' => '08126002001',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);

        $staff2 = User::create([
            'name' => 'Rian Warehouse Staff Sortir',
            'email' => 'staff2@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::WAREHOUSE_STAFF,
            'phone' => '08126002002',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);

        // 3 Drivers
        $driver1 = User::create([
            'name' => 'Budi Santoso (Driver)',
            'email' => 'driver1@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::DRIVER,
            'phone' => '08136003001',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        DriverProfile::create([
            'user_id' => $driver1->id,
            'employee_code' => 'DRV-001',
            'phone' => $driver1->phone,
            'address' => 'Jl. Krakatau No. 12, Medan',
            'license_number' => 'BII-9823412',
            'is_available' => true,
        ]);

        $driver2 = User::create([
            'name' => 'Doni Siregar (Driver)',
            'email' => 'driver2@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::DRIVER,
            'phone' => '08136003002',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        DriverProfile::create([
            'user_id' => $driver2->id,
            'employee_code' => 'DRV-002',
            'phone' => $driver2->phone,
            'address' => 'Jl. Brigjend Katamso No. 45, Medan',
            'license_number' => 'BII-7761234',
            'is_available' => true,
        ]);

        $driver3 = User::create([
            'name' => 'Joko Tarigan (Driver)',
            'email' => 'driver3@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::DRIVER,
            'phone' => '08136003003',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        DriverProfile::create([
            'user_id' => $driver3->id,
            'employee_code' => 'DRV-003',
            'phone' => $driver3->phone,
            'address' => 'Jl. Gatot Subroto No. 89, Binjai',
            'license_number' => 'BII-6651239',
            'is_available' => true,
        ]);

        // 2 Suppliers
        $supplier1 = User::create([
            'name' => 'PT. Maju Logistik Sentosa',
            'email' => 'supplier1@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::SUPPLIER,
            'phone' => '08216004001',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        SupplierProfile::create([
            'user_id' => $supplier1->id,
            'company_name' => 'PT. Maju Logistik Sentosa',
            'contact_name' => 'Ibu Maya',
            'phone' => $supplier1->phone,
            'address' => 'Kawasan Industri Medan (KIM) II',
            'region_id' => $regionMedan->id,
        ]);

        $supplier2 = User::create([
            'name' => 'CV. Berkah Tani Mandiri',
            'email' => 'supplier2@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::SUPPLIER,
            'phone' => '08216004002',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        SupplierProfile::create([
            'user_id' => $supplier2->id,
            'company_name' => 'CV. Berkah Tani Mandiri',
            'contact_name' => 'Pak Rudi',
            'phone' => $supplier2->phone,
            'address' => 'Jl. Irian Barat No. 10, Deli Serdang',
            'region_id' => $regionDeliSerdang->id,
        ]);

        // 3 Customers
        $customer1 = User::create([
            'name' => 'Siti Rahma',
            'email' => 'customer1@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::CUSTOMER,
            'phone' => '08526005001',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        CustomerProfile::create([
            'user_id' => $customer1->id,
            'name' => $customer1->name,
            'phone' => $customer1->phone,
            'address' => 'Jl. HM Yamin No. 22, Medan',
            'region_id' => $regionMedan->id,
        ]);

        $customer2 = User::create([
            'name' => 'Toko Elektronik Makmur',
            'email' => 'customer2@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::CUSTOMER,
            'phone' => '08526005002',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        CustomerProfile::create([
            'user_id' => $customer2->id,
            'name' => $customer2->name,
            'phone' => $customer2->phone,
            'address' => 'Komplek Pertokoan MMTC Blok A-12',
            'region_id' => $regionMMTC->id,
        ]);

        $customer3 = User::create([
            'name' => 'Ahmad Fauzi',
            'email' => 'customer3@antarbarang.com',
            'password' => Hash::make('password'),
            'role' => UserRole::CUSTOMER,
            'phone' => '08526005003',
            'is_active' => true,
            'email_verified_at' => $now,
        ]);
        CustomerProfile::create([
            'user_id' => $customer3->id,
            'name' => $customer3->name,
            'phone' => $customer3->phone,
            'address' => 'Jl. Veteran No. 78, Belawan',
            'region_id' => $regionBelawan->id,
        ]);

        // ==================== 5. 10 VEHICLES ====================
        $vehiclesData = [
            ['code' => 'TRK-01', 'plate_number' => 'BK 8101 AB', 'vehicle_type' => 'Blind Van', 'max_weight' => 800.00, 'max_volume' => 4.00, 'service_zone' => 'MEDAN_KOTA', 'current_driver_id' => $driver1->id],
            ['code' => 'TRK-02', 'plate_number' => 'BK 8102 AB', 'vehicle_type' => 'CDE Box', 'max_weight' => 2000.00, 'max_volume' => 9.00, 'service_zone' => 'DELI_SERDANG', 'current_driver_id' => $driver2->id],
            ['code' => 'TRK-03', 'plate_number' => 'BK 8103 AB', 'vehicle_type' => 'CDD Box', 'max_weight' => 4000.00, 'max_volume' => 14.00, 'service_zone' => 'BINJAI', 'current_driver_id' => $driver3->id],
            ['code' => 'TRK-04', 'plate_number' => 'BK 8104 AB', 'vehicle_type' => 'Blind Van', 'max_weight' => 800.00, 'max_volume' => 4.00, 'service_zone' => 'BELAWAN', 'current_driver_id' => null],
            ['code' => 'TRK-05', 'plate_number' => 'BK 8105 AB', 'vehicle_type' => 'CDE Bak', 'max_weight' => 2200.00, 'max_volume' => 8.00, 'service_zone' => 'MMTC', 'current_driver_id' => null],
            ['code' => 'TRK-06', 'plate_number' => 'BK 8106 AB', 'vehicle_type' => 'CDD Long', 'max_weight' => 5000.00, 'max_volume' => 22.00, 'service_zone' => 'MEDAN_KOTA', 'current_driver_id' => null],
            ['code' => 'TRK-07', 'plate_number' => 'BK 8107 AB', 'vehicle_type' => 'Fuso Engkel', 'max_weight' => 8000.00, 'max_volume' => 30.00, 'service_zone' => null, 'current_driver_id' => null],
            ['code' => 'TRK-08', 'plate_number' => 'BK 8108 AB', 'vehicle_type' => 'CDE Box', 'max_weight' => 2000.00, 'max_volume' => 9.00, 'service_zone' => 'BINJAI', 'current_driver_id' => null],
            ['code' => 'TRK-09', 'plate_number' => 'BK 8109 AB', 'vehicle_type' => 'Blind Van', 'max_weight' => 800.00, 'max_volume' => 4.00, 'service_zone' => 'MMTC', 'current_driver_id' => null],
            ['code' => 'TRK-10', 'plate_number' => 'BK 8110 AB', 'vehicle_type' => 'CDD Box', 'max_weight' => 4000.00, 'max_volume' => 14.00, 'service_zone' => 'DELI_SERDANG', 'current_driver_id' => null],
        ];

        $createdVehicles = [];
        foreach ($vehiclesData as $v) {
            $createdVehicles[] = Vehicle::create([
                'code' => $v['code'],
                'plate_number' => $v['plate_number'],
                'vehicle_type' => $v['vehicle_type'],
                'max_weight' => $v['max_weight'],
                'max_volume' => $v['max_volume'],
                'service_zone' => $v['service_zone'],
                'status' => VehicleStatus::TERSEDIA,
                'current_driver_id' => $v['current_driver_id'],
            ]);
        }

        // ==================== 6. SHIPMENTS (25 Shipments, All Statuses) ====================
        $shipmentsData = [
            // Status: menunggu_pickup (3 items)
            ['name' => 'Sparepart Mesin Pabrik', 'weight' => 45.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::MENUNGGU_PICKUP],
            ['name' => 'Karton Kemasan Makanan', 'weight' => 15.0, 'service' => $serviceEkonomi, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::MENUNGGU_PICKUP],
            ['name' => 'Peralatan Bengkel', 'weight' => 80.0, 'service' => $serviceTrucking, 'dest' => $regionBinjai, 'status' => ShipmentStatus::MENUNGGU_PICKUP],

            // Status: diterima_di_gudang (3 items)
            ['name' => 'Tekstil Gulungan', 'weight' => 120.0, 'service' => $serviceTrucking, 'dest' => $regionBelawan, 'status' => ShipmentStatus::DITERIMA_DI_GUDANG],
            ['name' => 'Obat-obatan Herbal', 'weight' => 10.0, 'service' => $serviceReguler, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DITERIMA_DI_GUDANG],
            ['name' => 'Bibit Tanaman Hias', 'weight' => 25.0, 'service' => $serviceEkonomi, 'dest' => $regionMedan, 'status' => ShipmentStatus::DITERIMA_DI_GUDANG],

            // Status: dalam_sortir (3 items)
            ['name' => 'Buku Cetak Pendidikan', 'weight' => 60.0, 'service' => $serviceReguler, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::DALAM_SORTIR],
            ['name' => 'Komponen Komputer', 'weight' => 8.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_SORTIR],
            ['name' => 'Kabel Listrik Industri', 'weight' => 150.0, 'service' => $serviceTrucking, 'dest' => $regionBinjai, 'status' => ShipmentStatus::DALAM_SORTIR],

            // Status: dalam_persiapan (Ready for Greedy Scheduling) (5 items)
            ['name' => 'Peralatan Sanitasi & Pipa', 'weight' => 210.0, 'service' => $serviceTrucking, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Bahan Baku Kimia Non-B3', 'weight' => 350.0, 'service' => $serviceTrucking, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Biji Kopi Arabika Mandailing', 'weight' => 180.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Keramik Lantai Marmer (Overweight Truk Penuh)', 'weight' => 850.0, 'service' => $serviceTrucking, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],
            ['name' => 'Paket Unallocated Extra Zone', 'weight' => 900.0, 'service' => $serviceTrucking, 'dest' => $regionBelawan, 'status' => ShipmentStatus::DALAM_PERSIAPAN],

            // Status: dijadwalkan (3 items)
            ['name' => 'Panel Surya Solar Cell', 'weight' => 90.0, 'service' => $serviceTrucking, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DIJADWALKAN],
            ['name' => 'Mesin Pompa Air Submersible', 'weight' => 40.0, 'service' => $serviceReguler, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DIJADWALKAN],
            ['name' => 'Perlengkapan Kantor', 'weight' => 20.0, 'service' => $serviceEkonomi, 'dest' => $regionMMTC, 'status' => ShipmentStatus::DIJADWALKAN],

            // Status: dalam_pengiriman (Active Manifest Assignment) (3 items)
            ['name' => 'Monitor LED Komputer', 'weight' => 18.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PENGIRIMAN],
            ['name' => 'Server Rack Mount 4U', 'weight' => 65.0, 'service' => $serviceTrucking, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PENGIRIMAN],
            ['name' => 'Switch Networking Cisco', 'weight' => 12.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DALAM_PENGIRIMAN],

            // Status: gagal_antar (1 item specifically required)
            ['name' => 'Paket Dokumen Tender Kontrak', 'weight' => 3.5, 'service' => $serviceReguler, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::GAGAL_ANTAR],

            // Status: diterima (3 items)
            ['name' => 'Pakaian Seragam Kerja', 'weight' => 30.0, 'service' => $serviceReguler, 'dest' => $regionMedan, 'status' => ShipmentStatus::DITERIMA],
            ['name' => 'Perabotan Meja Kayu Jati', 'weight' => 140.0, 'service' => $serviceTrucking, 'dest' => $regionBinjai, 'status' => ShipmentStatus::DITERIMA],
            ['name' => 'Susu Formula Anak', 'weight' => 22.0, 'service' => $serviceEkonomi, 'dest' => $regionDeliSerdang, 'status' => ShipmentStatus::DITERIMA],

            // Status: dibatalkan (1 item)
            ['name' => 'Barang Retur Dibatalkan Pengirim', 'weight' => 5.0, 'service' => $serviceEkonomi, 'dest' => $regionBelawan, 'status' => ShipmentStatus::DIBATALKAN],
        ];

        $createdShipments = [];
        $seq = 100;

        foreach ($shipmentsData as $s) {
            $seq++;
            $trackingNum = 'AB-' . date('Ymd') . '-' . str_pad($seq, 5, '0', STR_PAD_LEFT);
            $cost = max(25000.0, round($s['weight'] * 8500.0, 2));

            $shipment = Shipment::create([
                'tracking_number' => $trackingNum,
                'supplier_id' => ($seq % 2 === 0) ? $supplier1->id : $supplier2->id,
                'sender_name' => ($seq % 2 === 0) ? $supplier1->name : $supplier2->name,
                'sender_phone' => ($seq % 2 === 0) ? $supplier1->phone : $supplier2->phone,
                'customer_id' => ($seq % 3 === 0) ? $customer1->id : (($seq % 3 === 1) ? $customer2->id : $customer3->id),
                'service_id' => $s['service']->id,
                'origin_region_id' => $regionMMTC->id,
                'destination_region_id' => $s['dest']->id,
                'item_name' => $s['name'],
                'quantity' => 1,
                'weight' => $s['weight'],
                'length' => 40.0,
                'width' => 30.0,
                'height' => 30.0,
                'volume_weight' => 9.0,
                'shipping_cost' => $cost,
                'tariff_source' => 'internal',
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

            // Create initial status history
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

            // Create Billing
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

            // Calculate Priority Score
            $scoringService->calculate($shipment);

            $createdShipments[] = $shipment;
        }

        // ==================== 7. ACTIVE MANIFEST ====================
        // Manifest aktif untuk Driver 1 (Paket dalam_pengiriman)
        $activeManifest = Manifest::create([
            'manifest_number' => 'MNF-' . date('Ymd') . '-000101',
            'vehicle_id' => $createdVehicles[0]->id, // TRK-01 (Blind Van, 800 kg max)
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

        // Attach the 3 'dalam_pengiriman' shipments to active manifest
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

        // ==================== 8. ONE FULL TRUCK MANIFEST ====================
        // Create full truck manifest to satisfy "Minimal satu kapasitas truk penuh"
        $fullTruckManifest = Manifest::create([
            'manifest_number' => 'MNF-' . date('Ymd') . '-000999',
            'vehicle_id' => $createdVehicles[3]->id, // TRK-04 (Blind Van, max 800 kg)
            'driver_id' => $driver2->id,
            'destination_zone' => 'BELAWAN',
            'planned_departure_at' => $now->copy()->addHours(2),
            'status' => ManifestStatus::SIAP_BERANGKAT,
            'priority_algorithm' => 'greedy',
            'total_weight' => 800.00, // Exact 100% full capacity!
            'total_volume' => 3.90,
            'package_count' => 1,
        ]);
    }
}
