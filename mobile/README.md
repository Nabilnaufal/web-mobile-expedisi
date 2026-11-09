# PT. Antar Barang - Driver & Kurir Mobile App (Flutter GetX)

Aplikasi mobile resmi khusus Kurir / Driver lapangan PT. Antar Barang. Dibangun menggunakan framework **Flutter** dengan arsitektur **GetX Pattern** untuk manajemen state, dependency injection, dan route management.

---

## 📱 Fitur Utama Kurir

### 1. 🔐 Autentikasi Kurir
- Login dengan akun kurir (contoh: `driver1@antarbarang.com` / `password`).
- Dialog pengaturan alamat server API backend (bisa beralih antara Emulator `10.0.2.2`, Localhost `127.0.0.1`, atau IP Wi-Fi lokal).
- Penyimpanan sesi token login otomatis menggunakan `SharedPreferences`.

### 2. 📋 Penugasan Pengiriman (Manifest)
- Daftar manifest pengiriman yang ditugaskan ke kurir.
- Informasi armada mobil pickup/blind van, plat nomor, kapasitas muatan, dan zona tujuan.
- Detail seluruh paket pengiriman yang dimuat dalam manifest.

### 3. 📷 Barcode Scanner & Update Status Resi
- Pemindai barcode resi kamera live (`mobile_scanner`) dengan overlay viewfinder dan senter.
- Input manual nomor resi jika barcode label rusak atau tidak terbaca.
- **Aksi 1: Berhasil Pickup (COD Pickup)**:
  - Muncul otomatis saat scan paket berstatus `menunggu_pickup`.
  - Menampilkan jumlah uang tunai COD yang harus ditagihkan ke pengirim.
  - Saat dikonfirmasi, otomatis mengubah status menjadi `berhasil_pickup` dan melunasi tagihan COD di backend.
- **Aksi 2: Paket Diterima Customer**:
  - Muncul otomatis saat scan paket berstatus `dalam_pengiriman`.
  - Konfirmasi serah terima paket ke penerima dengan status `diterima`.
- **Aksi 3: Lapor Gagal Antar**:
  - Opsi jika rumah penerima kosong/terkunci dengan input alasan dan catatan kurir.

### 4. 🗺️ Peta Rute & Titik Kunjungan (TSP Nearest Neighbor)
- Menampilkan peta interaktif OpenStreetMap menggunakan `flutter_map` dan `latlong2`.
- **Algoritma Optimasi Rute (TSP)**: Menghitung urutan perhentian (*Stop 1 -> Stop 2 -> Stop 3*) secara otomatis menggunakan algoritma **Nearest Neighbor** berdasarkan titik pinpoint koordinat GPS pickup pengirim dan alamat penerima, dimulai dari Hub Utama DC MMTC Medan Estate sehingga kurir **tidak jalan bolak-balik atau muter-muter**.
- Garis polyline rute jalan tebal menghubungkan seluruh titik perhentian.
- Marker bernomor jelas untuk setiap urutan stop.
- Kartu informasi perhentian dengan tombol:
  - **Petunjuk Arah**: Buka navigasi langsung di Google Maps / Waze.
  - **Hubungi**: Panggil telepon pengirim atau penerima.
  - **Scan Resi**: Langsung membuka pemindai resi untuk paket di titik tersebut.

---

## 🛠️ Struktur Folder GetX

```text
mobile/lib/
├── app/
│   ├── data/
│   │   ├── models/
│   │   │   ├── manifest_model.dart
│   │   │   ├── route_stop_model.dart
│   │   │   ├── shipment_model.dart
│   │   │   └── user_model.dart
│   │   ├── providers/
│   │   │   └── api_provider.dart
│   │   └── services/
│   │       └── route_optimizer_service.dart
│   ├── modules/
│   │   ├── assignments/
│   │   │   ├── bindings/assignments_binding.dart
│   │   │   ├── controllers/assignments_controller.dart
│   │   │   └── views/
│   │   │       ├── assignment_detail_view.dart
│   │   │       └── assignments_view.dart
│   │   ├── auth/
│   │   │   ├── bindings/auth_binding.dart
│   │   │   ├── controllers/auth_controller.dart
│   │   │   └── views/login_view.dart
│   │   ├── home/
│   │   │   ├── bindings/home_binding.dart
│   │   │   ├── controllers/home_controller.dart
│   │   │   └── views/home_view.dart
│   │   ├── routing/
│   │   │   ├── bindings/routing_binding.dart
│   │   │   ├── controllers/routing_controller.dart
│   │   │   └── views/routing_view.dart
│   │   └── scan/
│   │       ├── bindings/scan_binding.dart
│   │       ├── controllers/scan_controller.dart
│   │       └── views/
│   │           ├── scan_result_dialog.dart
│   │           └── scan_view.dart
│   └── routes/
│       ├── app_pages.dart
│       └── app_routes.dart
└── main.dart
```

---

## 🚀 Cara Menjalankan

1. Pastikan backend Laravel sedang berjalan di port 8000:
   ```bash
   cd backend && php artisan serve --host=0.0.0.0 --port=8000
   ```
2. Jalankan aplikasi Flutter:
   ```bash
   cd mobile
   flutter run
   ```
3. Di layar login, gunakan akun kurir:
   - **Email**: `driver1@antarbarang.com`
   - **Password**: `password`
