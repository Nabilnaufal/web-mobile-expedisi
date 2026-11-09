<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\CustomerProfile;
use App\Models\DriverProfile;
use App\Models\InternalTariff;
use App\Models\Region;
use App\Models\Service;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // ==================== 1. REGIONS (Alami sinkron dengan API RajaOngkir Komerce) ====================
        $sumut = Region::create([
            'province_name' => 'Sumatera Utara',
            'city_name' => null,
            'district_name' => null,
            'external_provider_id' => '16', // ID Resmi Provinsi Sumatera Utara di RajaOngkir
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
            'external_provider_id' => '3496', // District ID Resmi Medan Kota di RajaOngkir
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
            'external_provider_id' => '3549', // District ID Resmi Lubuk Pakam di RajaOngkir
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
            'external_provider_id' => '3571', // District ID Resmi Binjai Kota di RajaOngkir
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
            'external_provider_id' => '3507', // District ID Resmi Medan Belawan di RajaOngkir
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
            'external_provider_id' => '3556', // District ID Resmi Percut Sei Tuan (Lokasi Hub MMTC) di RajaOngkir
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
            'description' => 'Layanan standar andal untuk pengiriman barang harian ke rumah & kantor.',
            'estimated_days' => '1-2 hari',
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

        // ==================== 5. 10 VEHICLES (Armada Mobil Pickup & Blind Van) ====================
        $vehiclesData = [
            ['code' => 'PKP-01', 'plate_number' => 'BK 8101 AB', 'vehicle_type' => 'Mobil Pickup', 'max_weight' => 1000.00, 'max_volume' => 5.00, 'service_zone' => 'MEDAN_KOTA', 'current_driver_id' => $driver1->id],
            ['code' => 'PKP-02', 'plate_number' => 'BK 8102 AB', 'vehicle_type' => 'Blind Van', 'max_weight' => 800.00, 'max_volume' => 4.00, 'service_zone' => 'DELI_SERDANG', 'current_driver_id' => $driver2->id],
            ['code' => 'PKP-03', 'plate_number' => 'BK 8103 AB', 'vehicle_type' => 'Mobil Pickup Box', 'max_weight' => 1000.00, 'max_volume' => 5.00, 'service_zone' => 'BINJAI', 'current_driver_id' => $driver3->id],
            ['code' => 'PKP-04', 'plate_number' => 'BK 8104 AB', 'vehicle_type' => 'Blind Van', 'max_weight' => 800.00, 'max_volume' => 4.00, 'service_zone' => 'BELAWAN', 'current_driver_id' => null],
            ['code' => 'PKP-05', 'plate_number' => 'BK 8105 AB', 'vehicle_type' => 'Mobil Pickup Bak', 'max_weight' => 1000.00, 'max_volume' => 5.00, 'service_zone' => 'MMTC', 'current_driver_id' => null],
            ['code' => 'PKP-06', 'plate_number' => 'BK 8106 AB', 'vehicle_type' => 'Mobil Pickup', 'max_weight' => 1000.00, 'max_volume' => 5.00, 'service_zone' => 'MEDAN_KOTA', 'current_driver_id' => null],
            ['code' => 'PKP-07', 'plate_number' => 'BK 8107 AB', 'vehicle_type' => 'Blind Van', 'max_weight' => 800.00, 'max_volume' => 4.00, 'service_zone' => null, 'current_driver_id' => null],
            ['code' => 'PKP-08', 'plate_number' => 'BK 8108 AB', 'vehicle_type' => 'Mobil Pickup Box', 'max_weight' => 1000.00, 'max_volume' => 5.00, 'service_zone' => 'BINJAI', 'current_driver_id' => null],
            ['code' => 'PKP-09', 'plate_number' => 'BK 8109 AB', 'vehicle_type' => 'Blind Van', 'max_weight' => 800.00, 'max_volume' => 4.00, 'service_zone' => 'MMTC', 'current_driver_id' => null],
            ['code' => 'PKP-10', 'plate_number' => 'BK 8110 AB', 'vehicle_type' => 'Mobil Pickup Bak', 'max_weight' => 1000.00, 'max_volume' => 5.00, 'service_zone' => 'DELI_SERDANG', 'current_driver_id' => null],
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
    }
}
