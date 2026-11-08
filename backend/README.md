# Sistem Informasi Manajemen Pengiriman Barang - PT. Antar Barang

Backend REST API lengkap berbasis **Laravel 12** untuk perusahaan ekspedisi pengiriman logistik **PT. Antar Barang**.

Sistem ini bertindak sebagai tulang punggung (backend-only) penyedia data untuk klien eksternal (aplikasi mobile Flutter bagi Driver dan Web Portal bagi Supplier/Customer/Staff).

---

## 🚀 Fitur Utama

* **REST API Murni**: Seluruh komunikasi menggunakan format standar JSON dengan error code dan format respons seragam.
* **Autentikasi Modern**: Menggunakan **Laravel Sanctum** untuk penerbitan token API Bearer bagi perangkat mobile dan web.
* **Tepat 5 Role Sistem**:
  1. `supplier` (Pengirim)
  2. `customer` (Penerima)
  3. `kepala_gudang` (Admin Master & Finansial)
  4. `warehouse_staff` (Operasional Hub Gudang)
  5. `driver` (Kurir Lapangan)
* **Algoritma Priority Scoring**: Penilaian cerdas antrean muatan paket (bobot layanan 40%, urgensi 30%, waktu tunggu 15%, berat/volume 15%).
* **Algoritma Penjadwalan Greedy**: Optimasi alokasi muatan ke armada truk dengan pendekatan *Best-Fit* berbasis zona dan kapasitas muatan.
* **Integrasi RajaOngkir Terkendali**: RajaOngkir hanya digunakan sebagai sumber referensi wilayah dan pembanding harga pasar, dengan mekanisme *graceful fallback* ke tarif internal jika provider eksternal offline.
* **Sistem Resi & Billing Otomatis**: Setiap order otomatis menerbitkan nomor resi internal (`AB-YYYYMMDD-XXXXX`) dan nomor invoice (`INV-YYYYMMDD-XXXXX`).
* **State Machine & Audit Tracking**: Transisi status paket divalidasi secara ketat (transisi ilegal ditolak HTTP 409 Conflict) dan seluruh jejak perubahan tercatat di riwayat tracking.

---

## 🛠️ Tumpukan Teknologi (Tech Stack)

* **Framework**: Laravel 12
* **Bahasa**: PHP 8.2+
* **Basis Data**: MySQL
* **Autentikasi**: Laravel Sanctum
* **Testing**: PHPUnit Automated Testing

---

## 📁 Struktur Direktori Backend

```
app/
├── Contracts/
│   └── TariffProviderInterface.php
├── Enums/
│   ├── BillingStatus.php
│   ├── ManifestStatus.php
│   ├── ShipmentStatus.php
│   ├── UserRole.php
│   ├── VehicleStatus.php
│   └── VerificationStatus.php
├── Exceptions/
│   └── IllegalStatusTransitionException.php
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       └── V1/
│   │           ├── AdminController.php
│   │           ├── AuthController.php
│   │           ├── BaseApiController.php
│   │           ├── CustomerController.php
│   │           ├── DriverController.php
│   │           ├── PublicController.php
│   │           ├── SupplierController.php
│   │           └── WarehouseController.php
│   └── Middleware/
│       └── CheckRole.php
├── Models/
│   ├── AuditLog.php
│   ├── Billing.php
│   ├── CustomerProfile.php
│   ├── DriverProfile.php
│   ├── InternalTariff.php
│   ├── Manifest.php
│   ├── ManifestItem.php
│   ├── RateQuote.php
│   ├── Region.php
│   ├── Service.php
│   ├── Shipment.php
│   ├── ShipmentStatusHistory.php
│   ├── SupplierProfile.php
│   ├── User.php
│   └── Vehicle.php
├── Policies/
│   ├── BillingPolicy.php
│   ├── ManifestPolicy.php
│   ├── ShipmentPolicy.php
│   └── UserPolicy.php
└── Services/
    ├── AuditLogService.php
    ├── BillingService.php
    ├── GreedySchedulingService.php
    ├── ManifestService.php
    ├── PriorityScoringService.php
    ├── RajaOngkirService.php
    ├── ReportService.php
    ├── ShipmentService.php
    ├── ShipmentStatusService.php
    ├── TariffCalculationService.php
    ├── TrackingService.php
    └── Tariff/
        ├── InternalTariffProvider.php
        └── RajaOngkirTariffProvider.php
```

---

## ⚡ Memulai Cepat (Quick Start)

### 1. Jalankan Migrasi & Seeder
```bash
php artisan migrate:fresh --seed
```

### 2. Jalankan Automated Test
```bash
php artisan test
```

### 3. Jalankan Server Dev
```bash
php artisan serve
```

---

## 📖 Dokumentasi Terinci

Dokumentasi arsitektur dan teknis lengkap dapat dibaca pada folder `docs/`:

* [Kredensial Akun Demo](docs/demo-credentials.md)
* [Spesifikasi Lengkap REST API](docs/api.md)
* [OpenAPI 3.0 YAML](docs/openapi.yaml)
* [Skema & Struktur Basis Data](docs/database.md)
* [Hak Akses & Matriks Role](docs/roles-and-permissions.md)
* [Alur Proses Bisnis Ekspedisi](docs/business-flow.md)
* [Kebijakan Integrasi RajaOngkir](docs/rajaongkir-integration.md)
* [Rumus & Logika Priority Scoring](docs/priority-scoring.md)
* [Algoritma Penjadwalan Greedy Best-Fit](docs/greedy-algorithm.md)
* [Panduan Deployment Produksi](docs/deployment.md)
