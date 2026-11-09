# Integrasi RajaOngkir & Kebijakan Tarif

Dokumen ini menjelaskan batas kewenangan integrasi RajaOngkir dan kebijakan penentuan tarif pengiriman pada PT. Antar Barang.

---

## 1. Peran RajaOngkir dalam Sistem

PT. Antar Barang adalah **perusahaan ekspedisi mandiri**, bukan agregator kurir pihak ketiga. Oleh karena itu, batasan integrasi RajaOngkir ditetapkan secara tegas sebagai berikut:

### Digunakan Untuk:
1. **Referensi Master Wilayah**: Mencocokkan nama provinsi dan kota/kabupaten dengan ID standar nasional.
2. **Benchmark / Referensi Harga**: Mengambil estimasi harga pasar sebagai pembanding daya saing tarif.
3. **Membantu Perhitungan Tarif**: Sebagai data komparasi saat tim bisnis menetapkan tarif promo atau margin layanan.

### DILARANG Keras Digunakan Untuk:
- Membuat order ke pihak ketiga (JNE, J&T, SiCepat, dll).
- Menerbitkan nomor resi ekspedisi lain.
- Memilih kurir atau ekspedisi pihak ketiga sebagai pelaksana pengiriman.
- Menampilkan nama ekspedisi lain sebagai penyedia layanan pengiriman PT. Antar Barang.

Semua nomor resi, manifest pengiriman, armada truk, kurir lapangan, dan status pelacakan merupakan **aset dan operasional internal milik PT. Antar Barang**.

---

## 2. Struktur Service Layer

```
App\Contracts\TariffProviderInterface
     ▲
     ├── App\Services\Tariff\InternalTariffProvider
     └── App\Services\Tariff\RajaOngkirTariffProvider
              ▲
              │ Diorkestrasi oleh
              ▼
App\Services\TariffCalculationService
```

### Aturan Penetapan Tarif:
1. **Layanan Reguler (REG) & Ekonomi (EKO)**: 
   - Sistem memanggil `RajaOngkirTariffProvider` untuk mengambil nilai tarif pasar langsung dari RajaOngkir Komerce API (`final_amount = reference_amount`).
   - Jika RajaOngkir gagal merespons (timeout, kuota habis, atau kendala jaringan):
     - Sistem otomatis beralih menggunakan tarif cadangan internal (`InternalTariffProvider`).
     - Kolom `fallback_used` diset menjadi `true`.
     - Proses order **tidak boleh gagal atau dibatalkan**.
     - API key eksternal **tidak boleh dibocorkan** ke response API client.
