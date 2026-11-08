# Algoritma Penjadwalan Greedy (Greedy Scheduling)

Algoritma Greedy pada Sistem Informasi Manajemen Pengiriman Barang PT. Antar Barang bertugas mengoptimalkan alokasi muatan paket ke dalam armada truk yang tersedia di Hub Utama MMTC Medan.

Service implementasi: `App\Services\GreedySchedulingService`.

---

## 1. Prinsip Kerja Algoritma

Algoritma menggunakan pendekatan **Route-Corridor + Greedy Best-Fit**:
1. **Hub asal tunggal**: fase awal berangkat dari Hub Utama MMTC, Sumatera Utara.
2. **Pengambilan antrean**: mengambil paket berstatus `dalam_persiapan` dalam scope provinsi aktif.
3. **Pengelompokan koridor**: paket dikelompokkan berdasarkan `regions.route_corridor`. Contoh ekspansi: Palembang dan Lampung dapat memakai koridor `SUMATERA_SELATAN`, sedangkan Aceh memakai koridor berbeda.
4. **Pengurutan prioritas**: skor dihitung ulang otomatis, lalu paket diurutkan descending berdasarkan `priority_score`.
5. **Penyaringan truk**: hanya armada berstatus `tersedia` yang belum dikunci oleh manifest aktif yang dipertimbangkan.
6. **Route lock**: satu truk hanya boleh menerima satu koridor dalam satu siklus optimasi. Paket dari koridor berlawanan tidak pernah dicampur.
7. **Pencocokan armada**: `service_zone` dapat mengunci truk ke satu kota, satu koridor, atau dibiarkan kosong untuk truk general.
8. **Strategi Best-Fit**:
   - Jika terdapat beberapa truk yang mampu memuat paket (kapasitas berat dan volume tersisa mencukupi), sistem memilih **truk dengan sisa kapasitas paling kecil yang tetap mencukupi**.
   - Strategi ini meminimalkan sisa ruang kosong (*wasted space*) dan memaksimalkan utilisasi kapasitas truk.
9. **Pengurangan kapasitas**: kurangi kapasitas berat dan volume pada truk terpilih.
10. **Aturan full load**: rekomendasi route-optimized belum boleh berangkat sebelum salah satu batas kapasitas fisik tercapai dan minimal dua paket tersedia.
11. **Commit opsional**: request dengan `commit=true` membuat draft manifest otomatis untuk rekomendasi yang full load. Draft tetap harus diverifikasi dan dimuat oleh Warehouse Staff sebelum ditandai siap berangkat.
12. **Penanganan paket sisa**: paket tanpa armada kompatibel masuk daftar `menunggu_penjadwalan` dengan alasan yang dapat ditindaklanjuti.

---

## 2. Struktur Respon Optimasi

Endpoint: `POST /api/v1/warehouse/scheduling/optimize`

```json
{
  "success": true,
  "message": "Optimasi penjadwalan Greedy berhasil dijalankan",
  "data": {
    "optimized_at": "2026-11-08T11:45:00+07:00",
    "hub": {
      "name": "Hub Utama MMTC Medan",
      "province": "Sumatera Utara",
      "zone_code": "MMTC"
    },
    "route_rule": "Paket hanya digabungkan jika koridor perjalanannya sama.",
    "full_load_rule": "Truk route-optimized belum boleh berangkat sebelum full load.",
    "total_shipments_evaluated": 15,
    "total_allocated": 12,
    "total_unallocated": 3,
    "truk_digunakan": [
      {
        "vehicle_id": 1,
        "code": "TRK-01",
        "plate_number": "BK 8101 AB",
        "route_corridor": "SUMATERA_UTARA",
        "muatan_terisi_kg": 660.0,
        "jumlah_paket": 6,
        "full_load": false,
        "boleh_berangkat": false
      }
    ],
    "daftar_paket_teralokasi": [
      {
        "shipment_id": 10,
        "tracking_number": "AB-20261106-00101",
        "destination_zone": "MEDAN_KOTA",
        "weight": 210.0,
        "priority_score": 85.0,
        "vehicle_id": 1,
        "vehicle_code": "TRK-01",
        "priority_order": 1,
        "route_corridor": "SUMATERA_UTARA",
        "reason": "Best-Fit Greedy · koridor SUMATERA_UTARA · prioritas 85"
      }
    ],
    "daftar_paket_belum_teralokasi": [
      {
        "shipment_id": 14,
        "tracking_number": "AB-20261106-00105",
        "destination_zone": "BELAWAN",
        "weight": 900.0,
        "priority_score": 45.0,
        "status": "menunggu_penjadwalan",
        "route_corridor": "SUMATERA_UTARA",
        "reason": "Tidak ada truk yang kapasitasnya cukup dan kompatibel dengan koridor tujuan"
      }
    ],
    "rekomendasi_manifest": [
      {
        "vehicle_id": 1,
        "vehicle_code": "TRK-01",
        "route_corridor": "SUMATERA_UTARA",
        "destination_zone": "MEDAN_KOTA",
        "destination_zones": ["MEDAN_KOTA", "DELI_SERDANG"],
        "package_count": 6,
        "total_weight": 660.0,
        "load_factor": 82.5,
        "full_load": false,
        "departure_eligible": false,
        "shipment_ids": [10, 11, 12]
      }
    ],
    "created_manifests": [],
    "blocked_manifests": [
      {
        "vehicle_code": "TRK-01",
        "route_corridor": "SUMATERA_UTARA",
        "reason": "Menunggu full load dan minimal 2 paket."
      }
    ]
  }
}
```
