# Dokumentasi Lengkap REST API PT. Antar Barang

Prefix Endpoint: `/api/v1`  
Semua request privat wajib menyertakan header:
```text
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>
```

---

## 1. Format Standar Respons

### Respons Sukses (HTTP 200, 201)
```json
{
  "success": true,
  "message": "Data berhasil diproses",
  "data": {},
  "meta": {}
}
```

### Respons Gagal (HTTP 400, 401, 403, 404, 409, 422, 500)
```json
{
  "success": false,
  "message": "Deskripsi kesalahan",
  "errors": {},
  "code": "ERROR_CODE"
}
```

---

## 2. Autentikasi (`/api/v1/auth`)

### A. Login
* **Method**: `POST`
* **URL**: `/api/v1/auth/login`
* **Role**: Publik
* **Body**:
```json
{
  "email": "driver1@antarbarang.com",
  "password": "password",
  "device_name": "Flutter Mobile"
}
```
* **Contoh Curl**:
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"driver1@antarbarang.com","password":"password"}'
```
* **Respons Sukses (200)**:
```json
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "token": "1|abc123plainTextToken",
    "token_type": "Bearer",
    "user": {
      "id": 4,
      "name": "Budi Santoso (Driver)",
      "email": "driver1@antarbarang.com",
      "role": "driver"
    }
  }
}
```

### B. Info Akun Saya
* **Method**: `GET`
* **URL**: `/api/v1/auth/me`
* **Role**: Terautentikasi (Semua)

### C. Logout
* **Method**: `POST`
* **URL**: `/api/v1/auth/logout`
* **Role**: Terautentikasi (Semua)

---

## 3. Publik (`/api/v1/public`)

### A. Cari Wilayah
* **Method**: `GET`
* **URL**: `/api/v1/public/regions/search?q=Medan`
* **Role**: Publik

### B. Daftar Layanan Aktif
* **Method**: `GET`
* **URL**: `/api/v1/public/services`
* **Role**: Publik

### C. Cek Estimasi Tarif (Quote)
* **Method**: `POST`
* **URL**: `/api/v1/public/tariffs/quote`
* **Role**: Publik
* **Body**:
```json
{
  "origin_region_id": 2,
  "destination_region_id": 4,
  "service_id": 2,
  "weight": 5.0,
  "length": 30,
  "width": 20,
  "height": 20
}
```
* **Respons Sukses (200)**:
```json
{
  "success": true,
  "message": "Estimasi tarif berhasil dihitung",
  "data": {
    "quote_id": 1,
    "origin": "Pasar Merah, Medan Kota, Kota Medan, Sumatera Utara",
    "destination": "Setia, Binjai Kota, Kota Binjai, Sumatera Utara",
    "service": {
      "id": 2,
      "name": "Layanan Reguler",
      "code": "REG",
      "estimated_days": "1-2 hari"
    },
    "weight": 5.0,
    "shipping_cost": 45000.0,
    "reference_cost": null,
    "tariff_source": "internal",
    "fallback_used": false
  }
}
```

### C. Lacak Nomor Resi
* **Method**: `GET`
* **URL**: `/api/v1/public/tracking/{tracking_number}`
* **Role**: Publik

---

## 4. Supplier (`/api/v1/supplier`)
Role Wajib: `supplier`

* `GET /api/v1/supplier/profile`: Profil pengirim beserta identitas akun login
* `PUT /api/v1/supplier/profile`: Perbarui nama, email, telepon, dan data profil pengirim
  * Perubahan email atau password wajib menyertakan `current_password`
  * Password baru memakai `password` dan `password_confirmation` (minimal 8 karakter)
* `GET /api/v1/supplier/notifications`: Notifikasi aktivitas status paket milik pengirim
* `GET /api/v1/supplier/shipments`: Daftar paket kiriman pengirim
* `POST /api/v1/supplier/shipments`: Buat order pengiriman baru
  * Menerbitkan nomor resi internal unik `AB-YYYYMMDD-XXXXX`
  * Menerbitkan invoice otomatis `INV-YYYYMMDD-XXXXX`
* `GET /api/v1/supplier/shipments/{id}`: Detail paket milik pengirim
* `GET /api/v1/supplier/shipments/{id}/tracking`: Lacak riwayat status
* `GET /api/v1/supplier/shipments/{id}/billing`: Info invoice & pembayaran

---

## 5. Warehouse Staff (`/api/v1/warehouse`)
Role Wajib: `warehouse_staff` atau `kepala_gudang`

* `GET /api/v1/warehouse/incoming-shipments`: Antrean paket masuk ke hub
* `GET /api/v1/warehouse/resources`: Armada tersedia dan driver aktif untuk penyusunan manifest
* `POST /api/v1/warehouse/shipments/{id}/receive`: Terima paket fisik di hub (`diterima_di_gudang`)
* `POST /api/v1/warehouse/shipments/{id}/sort`: Pindahkan ke sortir (`dalam_sortir`)
* `GET /api/v1/warehouse/sorting-queue`: Daftar paket dalam pemilahan zona
* `GET /api/v1/warehouse/preparation-queue`: Daftar paket siap masuk optimasi rute
* `POST /api/v1/warehouse/shipments/{id}/prepare`: Pindahkan ke antrean persiapan muat (`dalam_persiapan`)
* `POST /api/v1/warehouse/scheduling/optimize`: **Jalankan Optimasi Greedy & Priority Scoring**
  * Body opsional: `{ "commit": true }` untuk otomatis membuat draft manifest hanya untuk truk yang sudah full load.
  * Paket dikelompokkan berdasarkan `route_corridor`; koridor berbeda tidak boleh bercampur dalam satu truk.
* `GET /api/v1/warehouse/manifests`: Daftar surat jalan manifest
* `POST /api/v1/warehouse/manifests`: Buat manifest baru
* `POST /api/v1/warehouse/manifests/{id}/items`: Tambah paket ke manifest
* `DELETE /api/v1/warehouse/manifests/{id}/items/{item_id}`: Hapus paket dari manifest
* `POST /api/v1/warehouse/manifests/{id}/verify`: Verifikasi barcode paket
* `POST /api/v1/warehouse/manifests/{id}/load`: Muat paket ke truk
* `POST /api/v1/warehouse/manifests/{id}/ready`: Tandai manifest siap berangkat
* `GET /api/v1/warehouse/scan-history`: Riwayat rekaman scan & status

---

## 6. Driver / Kurir Mobile (`/api/v1/driver`)
Role Wajib: `driver`

* `GET /api/v1/driver/profile`: Profil kurir
* `GET /api/v1/driver/assignments`: Daftar manifest yang ditugaskan ke kurir
* `GET /api/v1/driver/assignments/{id}`: Detail manifest & muatan paket
* `GET /api/v1/driver/shipments/{id}`: Rincian paket tujuan
* `POST /api/v1/driver/shipments/{id}/status`: Perbarui status ke `dalam_pengiriman` atau `diterima`
* `POST /api/v1/driver/shipments/{id}/failed-delivery`: Lapor gagal antar dengan alasan & catatan

---

## 7. Customer / Penerima (`/api/v1/customer`)
Role Wajib: `customer`

* `GET /api/v1/customer/profile`: Profil pelanggan
* `PUT /api/v1/customer/profile`: Perbarui nama, email, telepon, dan password akun penerima
  * Perubahan email atau password wajib menyertakan `current_password`
* `GET /api/v1/customer/tracking/{resi}`: Lacak nomor resi
* `POST /api/v1/customer/tracking/{resi}/confirm-receipt`: Konfirmasi barang telah sampai dan diterima

---

## 8. Kepala Gudang (`/api/v1/admin`)
Role Wajib: `kepala_gudang`

* `GET /api/v1/admin/users`: Kelola daftar user sistem
* `POST /api/v1/admin/users`: Tambah akun user baru
* `PATCH /api/v1/admin/users/{id}/activate`: Aktifkan akun
* `PATCH /api/v1/admin/users/{id}/deactivate`: Nonaktifkan akun
* `GET|POST|PUT /api/v1/admin/regions`: Kelola wilayah & zona
* `GET|POST|PUT /api/v1/admin/services`: Kelola produk layanan
* `GET|POST|PUT /api/v1/admin/tariffs`: Kelola tarif internal PT. Antar Barang
* `GET|POST|PUT /api/v1/admin/vehicles`: Kelola data armada truk
* `GET /api/v1/admin/drivers`: Pantau daftar driver aktif
* `GET /api/v1/admin/billings`: Pantau tagihan invoice
* `PATCH /api/v1/admin/billings/{id}/confirm-payment`: Konfirmasi lunas pembayaran invoice
* `GET /api/v1/admin/reports/shipments`: Laporan volume & pendapatan pengiriman
* `GET /api/v1/admin/reports/billings`: Laporan rekapitulasi keuangan invoice
* `GET /api/v1/admin/reports/delivery-performance`: Laporan performa ketepatan antar
