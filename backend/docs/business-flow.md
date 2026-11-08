# Alur Bisnis Pengiriman PT. Antar Barang

Dokumen ini menjelaskan alur operasional menyeluruh sistem ekspedisi PT. Antar Barang dari tahap pemesanan awal oleh pengirim hingga penerimaan oleh pembeli.

---

## 1. Diagram Alur Operasional

```
[1. Supplier]
     │ Minta Quote Tarif & Buat Order
     ▼
[Status: MENUNGGU_PICKUP]
     │ Otomatis terbit Resi (AB-...) & Invoice (INV-...)
     │ Tim gudang/jemput mengambil barang
     ▼
[2. Hub Gudang Pusat]
     │ Staff terima barang -> [Status: DITERIMA_DI_GUDANG]
     │ Staff scan & sortir rute -> [Status: DALAM_SORTIR]
     │ Staff siapkan di bay keberangkatan -> [Status: DALAM_PERSIAPAN]
     ▼
[3. Penjadwalan & Optimasi]
     │ Staff jalankan Priority Scoring & Greedy Scheduling
     │ Sistem kalkulasi Best-Fit truk & sisa kapasitas
     │ Staff review & buat Manifest -> [Status: DIJADWALKAN]
     │ Verifikasi barcode & Muat ke truk
     ▼
[4. Pengiriman oleh Driver]
     │ Driver ambil manifest di aplikasi Flutter
     │ Driver berangkat -> [Status: DALAM_PENGIRIMAN]
     │ Driver antar ke alamat tujuan
     ├──► Sukses: Driver update / Customer konfirmasi -> [Status: DITERIMA]
     └──► Gagal: Driver lapor alasan -> [Status: GAGAL_ANTAR]
             │ (Otomatis masuk antrean untuk dijadwalkan ulang)
```

---

## 2. Rincian Alur Per Tahap

### A. Alur Supplier (Pengirim)
1. Supplier login untuk mendapatkan Sanctum Token.
2. Meminta kalkulasi estimasi tarif dengan menyertakan wilayah asal, tujuan, berat, dimensi (PxLxT), dan pilihan layanan (Ekonomi, Reguler, Trucking).
3. Mengonfirmasi pesanan pengiriman.
4. Sistem membuat data `shipments`, menerbitkan nomor resi internal unik (`AB-YYYYMMDD-XXXXX`), membuat data tagihan `billings` (`INV-YYYYMMDD-XXXXX`), dan mencatat status `menunggu_pickup` pada riwayat tracking.

### B. Alur Warehouse Staff (Gudang Hub)
1. Staff memonitor paket masuk melalui endpoint `GET /api/v1/warehouse/incoming-shipments`.
2. Saat barang tiba di gudang, staff melakukan penerimaan fisik melalui `POST /api/v1/warehouse/shipments/{id}/receive` (`diterima_di_gudang`).
3. Staff melakukan pemilahan berdasarkan zona tujuan (`dalam_sortir`).
4. Paket yang selesai disortir dipindahkan ke status `dalam_persiapan`.
5. Staff memicu optimasi `POST /api/v1/warehouse/scheduling/optimize`. Sistem menghitung **Priority Score** (bobot layanan, urgensi, waktu tunggu, berat) lalu mengalokasikan paket ke truk tersedia dengan algoritma **Greedy Best-Fit**.
6. Staff membuat manifest resmi berdasarkan rekomendasi sistem.
7. Paket diverifikasi satu per satu (`verify`) dan dimuat ke truk (`load`).
8. Manifest ditandai `siap_berangkat`.

### C. Alur Driver (Kurir Mobile)
1. Driver login di aplikasi mobile dan mengambil daftar penugasan aktif (`GET /api/v1/driver/assignments`).
2. Driver melihat alamat tujuan dan rincian penerima.
3. Saat mulai perjalanan, status paket diperbarui menjadi `dalam_pengiriman`.
4. Jika paket berhasil diserahkan, status diubah menjadi `diterima`.
5. Jika penerima tidak ada atau alamat salah, driver memilih opsi **Gagal Antar** disertai alasan dan catatan. Paket kembali ke status `gagal_antar` dan otomatis masuk ke antrean penjadwalan ulang.

### D. Alur Customer (Penerima)
1. Customer dapat melacak status paket secara publik atau lewat akunnya menggunakan nomor resi.
2. Ketika kurir mengantarkan barang (`dalam_pengiriman`), customer dapat melakukan konfirmasi penerimaan langsung dari aplikasinya via `POST /api/v1/customer/tracking/{resi}/confirm-receipt`.

### E. Alur Kepala Gudang (Supervisor)
1. Mengawasi operasional harian melalui dashboard laporan pengiriman, billing, dan performa kurir.
2. Mengelola master tarif, kendaraan, wilayah, dan akun pengguna.
3. Melakukan verifikasi bukti pembayaran tagihan dan mengubah status invoice menjadi `paid`.
