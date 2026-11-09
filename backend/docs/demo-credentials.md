# Akun Demo & Kredensial - PT. Antar Barang

Sistem telah dilengkapi dengan seeder akun demo untuk kelima role resmi. Semua akun menggunakan password default: `password`.

| No | Role | Nama | Email | Password | Kegunaan Utama |
|---|---|---|---|---|---|
| 1 | **Kepala Gudang** | Pak Hendra Kepala Gudang | `kepalagudang@antarbarang.com` | `password` | Mengelola akun staf operasional (driver & warehouse staff), monitoring tagihan COD pickup, serta memantau dan mengekspor laporan keuangan & operasional ke CSV/Excel. |
| 2 | **Warehouse Staff** | Agus Warehouse Staff Hub | `staff1@antarbarang.com` | `password` | Menerima paket di Hub, melakukan sortir, menjalankan algoritma Greedy, membuat & memverifikasi manifest. |
| 3 | **Warehouse Staff** | Rian Warehouse Staff Sortir | `staff2@antarbarang.com` | `password` | Membantu proses scan barcode, verifikasi fisik barang, dan pemuatan ke truk. |
| 4 | **Driver / Kurir** | Budi Santoso | `driver1@antarbarang.com` | `password` | Login via Mobile Flutter API, melihat penugasan manifest aktif, update status ke Dalam Pengiriman & Diterima. |
| 5 | **Driver / Kurir** | Doni Siregar | `driver2@antarbarang.com` | `password` | Driver cadangan untuk manifest siap berangkat. |
| 6 | **Driver / Kurir** | Joko Tarigan | `driver3@antarbarang.com` | `password` | Driver rute Binjai dan sekitarnya. |
| 7 | **Supplier / Pengirim** | PT. Maju Logistik Sentosa | `supplier1@antarbarang.com` | `password` | Meminta quote tarif, membuat pengiriman barang, memantau resi dan tagihan invoice pengiriman. |
| 8 | **Supplier / Pengirim** | CV. Berkah Tani Mandiri | `supplier2@antarbarang.com` | `password` | Supplier pengirim komoditas agrikultur dan bahan baku. |
| 9 | **Customer / Penerima** | Siti Rahma | `customer1@antarbarang.com` | `password` | Melacak status nomor resi dan mengonfirmasi penerimaan paket. |
| 10 | **Customer / Penerima** | Toko Elektronik Makmur | `customer2@antarbarang.com` | `password` | Penerima barang dagangan di komplek MMTC. |
| 11 | **Customer / Penerima** | Ahmad Fauzi | `customer3@antarbarang.com` | `password` | Penerima di area Belawan. |

---

### Cara Menggunakan Token Bearer untuk Pengujian API:
1. Kirim request `POST /api/v1/auth/login`:
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "driver1@antarbarang.com",
    "password": "password",
    "device_name": "Mobile Flutter"
  }'
```
2. Salin token dari respon `data.token`.
3. Sertakan header pada setiap request privat:
```text
Authorization: Bearer <plain-text-token>
```
