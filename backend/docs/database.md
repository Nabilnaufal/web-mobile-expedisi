# Dokumentasi Skema Basis Data

Sistem Informasi Manajemen Pengiriman Barang PT. Antar Barang menggunakan database relasional MySQL.

---

## 1. Daftar Tabel Utama

### `users`
Menyimpan identitas autentikasi semua pengguna sistem.
- `id` (BIGINT, PK, Auto Increment)
- `name` (VARCHAR(255))
- `email` (VARCHAR(255), Unique)
- `password` (VARCHAR(255))
- `role` (ENUM: `supplier`, `customer`, `kepala_gudang`, `warehouse_staff`, `driver`)
- `phone` (VARCHAR(30), Nullable)
- `route_corridor` (VARCHAR(80), Koridor perjalanan, mis. `SUMATERA_SELATAN`)
- `route_sequence` (INT, urutan DC pada koridor)
- `is_active` (BOOLEAN, Default: true)
- `email_verified_at` (TIMESTAMP, Nullable)
- `created_at`, `updated_at`

### `supplier_profiles` & `customer_profiles` & `driver_profiles`
Menyimpan data profil spesifik peran pengguna (1-to-1 dengan `users`).
- Relasi: `user_id` -> FK ke `users.id` (onDelete: cascade).
- `region_id` -> FK ke `regions.id` (onDelete: set null).

### `regions`
Menyimpan hierarki wilayah pengiriman dan penetapan zona rute.
- `id` (BIGINT, PK)
- `parent_id` (BIGINT, Nullable, Self-referencing FK)
- `province_name`, `city_name`, `district_name`, `village_name` (VARCHAR)
- `external_provider_id` (VARCHAR(50), ID kota referensi RajaOngkir)
- `zone_code` (VARCHAR(50), e.g. `MEDAN_KOTA`, `BINJAI`, `DELI_SERDANG`)
- `is_active` (BOOLEAN, Default: true)

### `services`
Daftar produk layanan ekspedisi PT. Antar Barang.
- `id` (BIGINT, PK)
- `code` (VARCHAR(50), Unique: `EKO`, `REG`, `TRK`)
- `name` (VARCHAR(255): Layanan Ekonomi, Layanan Reguler, Layanan Trucking)
- `service_type` (VARCHAR(50))
- `estimated_days` (VARCHAR(50))
- `active` (BOOLEAN)

### `internal_tariffs`
Tabel tarif internal resmi PT. Antar Barang.
- `service_id` -> FK ke `services.id`
- `origin_region_id` -> FK ke `regions.id` (Nullable)
- `destination_region_id` -> FK ke `regions.id`
- `destination_zone` (VARCHAR(50), Nullable)
- `minimum_charge` (DECIMAL(12,2))
- `rate_per_kg`, `rate_per_volume` (DECIMAL(12,2))
- `minimum_weight` (DECIMAL(8,2))
- `volume_divisor` (INT, Default: 4000)
- `surcharge` (DECIMAL(12,2))
- `effective_from`, `effective_until` (TIMESTAMP)

### `vehicles`
Armada truk dan kendaraan operasional PT. Antar Barang.
- `code` (VARCHAR(50), Unique, e.g. `TRK-01`)
- `plate_number` (VARCHAR(50), Unique)
- `vehicle_type` (VARCHAR(50), e.g. `Blind Van`, `CDE Box`, `CDD Long`)
- `max_weight` (DECIMAL(10,2), Kapasitas beban maksimal dalam kg)
- `max_volume` (DECIMAL(10,2), Kapasitas volume maksimal dalam m3)
- `service_zone` (VARCHAR(50), Nullable, Zona rute layanan)
- `status` (ENUM: `tersedia`, `dalam_perjalanan`, `perawatan`, `nonaktif`)
- `current_driver_id` -> FK ke `users.id` (Nullable)
- `deleted_at` (Soft Delete)

### `shipments`
Data transaksi paket pengiriman utama.
- `id` (BIGINT, PK)
- `tracking_number` (VARCHAR(60), Unique, Format: `AB-YYYYMMDD-XXXXXX`)
- `supplier_id` -> FK ke `users.id`
- `customer_id` -> FK ke `users.id` (Nullable)
- `service_id` -> FK ke `services.id`
- `origin_region_id`, `destination_region_id` -> FK ke `regions.id`
- `item_name` (VARCHAR)
- `quantity`, `weight`, `length`, `width`, `height`, `volume_weight`
- `shipping_cost`
- `tariff_source` (VARCHAR(50))
- `current_status` (ENUM: `menunggu_pickup`, `diterima_di_gudang`, `dalam_sortir`, `dalam_persiapan`, `dijadwalkan`, `dalam_pengiriman`, `diterima`, `gagal_antar`, `dibatalkan`)
- `priority_score` (DECIMAL(5,2))
- `priority_breakdown` (JSON)
- `requested_at`, `received_at`, `scheduled_at`, `delivered_at` (TIMESTAMP)
- `failed_delivery_reason`, `failed_delivery_note` (TEXT)
- `deleted_at` (Soft Delete)

### `manifests` & `manifest_items`
Dokumen jalan distribusi truk dan daftar muatan barang.
- `manifest_number` (VARCHAR(60), Unique, Format: `MNF-YYYYMMDD-XXXXXX`)
- `vehicle_id` -> FK ke `vehicles.id`
- `driver_id` -> FK ke `users.id`
- `destination_zone` (VARCHAR(50))
- `status` (ENUM: `draft`, `siap_berangkat`, `dalam_perjalanan`, `selesai`, `dibatalkan`)
- `total_weight`, `total_volume`, `package_count`
- `items`: relasi many-to-many ke `shipments` dengan atribut `priority_order`, `verification_status` (`unverified`, `verified`, `rejected`), dan `loaded_at`.

### `billings`
Tagihan pembayaran pengiriman.
- `invoice_number` (VARCHAR(60), Unique, Format: `INV-YYYYMMDD-XXXXXX`)
- `shipment_id` -> FK ke `shipments.id` (onDelete: cascade)
- `supplier_id` -> FK ke `users.id`
- `amount` (DECIMAL(12,2))
- `status` (ENUM: `unpaid`, `pending_confirmation`, `paid`, `cancelled`)
- `payment_reference`, `paid_at`, `confirmed_by` (FK ke `users.id`)

### `shipment_status_histories`
Audit jejak rekam (tracking log) setiap perubahan status paket secara lengkap.
- `shipment_id`, `user_id`, `manifest_id`, `vehicle_id`
- `old_status`, `new_status`
- `note`, `source` (`web`, `mobile`, `system`), `metadata` (JSON), `changed_at`
