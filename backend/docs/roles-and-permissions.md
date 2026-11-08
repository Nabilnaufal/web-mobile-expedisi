# Hak Akses & Matriks Role Sistem

Sistem Informasi Manajemen Pengiriman Barang PT. Antar Barang dirancang dengan prinsip **Least Privilege** dan memiliki **tepat 5 role** tanpa peran Dispatcher.

---

## 1. Matriks Akses Per Role

| Fitur / Aksi | Supplier | Customer | Warehouse Staff | Driver | Kepala Gudang |
|---|:---:|:---:|:---:|:---:|:---:|
| **Login & Logout Sanctum API** | Ya | Ya | Ya | Ya | Ya |
| **Cek Estimasi Tarif (Quote)** | Ya | Ya (Publik) | Ya | Ya | Ya |
| **Lacak Nomor Resi (Tracking)** | Ya (Miliknya) | Ya | Ya | Ya (Ditugaskan) | Ya (Semua) |
| **Buat Pengiriman (Shipment)** | Ya | Tidak | Tidak | Tidak | Ya |
| **Lihat Invoice / Billing** | Ya (Miliknya) | Tidak | Tidak | Tidak | Ya (Semua) |
| **Konfirmasi Pembayaran Billing**| Tidak | Tidak | Tidak | Tidak | Ya |
| **Terima Paket di Gudang** | Tidak | Tidak | Ya | Tidak | Ya |
| **Proses Sortir & Persiapan** | Tidak | Tidak | Ya | Tidak | Ya |
| **Jalankan Optimasi Greedy** | Tidak | Tidak | Ya | Tidak | Ya |
| **Buat & Kelola Manifest** | Tidak | Tidak | Ya | Tidak | Ya |
| **Verifikasi & Load Paket ke Truk**| Tidak | Tidak | Ya | Tidak | Ya |
| **Ambil Penugasan Driver** | Tidak | Tidak | Tidak | Ya (Miliknya) | Ya |
| **Update Status Antar (Jalan/Sampai)**| Tidak | Tidak | Tidak | Ya (Miliknya) | Ya |
| **Lapor Gagal Antar** | Tidak | Tidak | Tidak | Ya (Miliknya) | Ya |
| **Konfirmasi Penerimaan Barang** | Tidak | Ya (Penerima) | Tidak | Tidak | Tidak |
| **Kelola Master User & Wilayah** | Tidak | Tidak | Tidak | Tidak | Ya |
| **Kelola Master Armada & Tarif** | Tidak | Tidak | Tidak | Tidak | Ya |
| **Laporan Operasional & Performa**| Tidak | Tidak | Tidak | Tidak | Ya |

---

## 2. Larangan Spesifik (Strict Constraints)

1. **Role Dispatcher Dilarang**: Semua tugas pengaturan jadwal, alokasi armada, dan optimasi greedy dilakukan oleh **Warehouse Staff** dan disupervisi oleh **Kepala Gudang**.
2. **Isolasi Data Antar Supplier**: Supplier hanya dapat mengakses data shipment dan billing yang memiliki `supplier_id` sesuai akunnya. Akses data supplier lain menghasilkan HTTP 403 Forbidden.
3. **Isolasi Tugas Driver**: Driver hanya dapat mengakses manifest dan mengubah status paket yang telah ditugaskan secara resmi kepada dirinya.
4. **Validasi State Machine**: Transisi status ilegal (seperti melompati tahapan penerimaan gudang atau mengubah paket yang sudah diterima menjadi status lain) ditolak secara otomatis dengan HTTP 409 Conflict.
