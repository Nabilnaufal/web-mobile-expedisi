# Algoritma Priority Scoring

Sistem PT. Antar Barang menggunakan algoritma **Priority Scoring** untuk menentukan urutan prioritas pemuatan paket ke armada pengiriman di gudang hub.

---

## 1. Bobot Skor (Maksimal 100 Poin)

| Komponen | Bobot Maksimal | Deskripsi & Kriteria Penilaian |
|---|:---:|---|
| **Layanan (Service)** | **40 Poin** | Prioritas berdasarkan komitmen SLA layanan:<br>• **Trucking (TRK)**: 40 poin<br>• **Reguler (REG)**: 30 poin<br>• **Ekonomi (EKO)**: 20 poin |
| **Urgensi (Urgency)** | **30 Poin** | Tingkat kedaruratan penanganan paket:<br>• **Pengantaran Ulang (Pernah Gagal Antar)**: 30 poin (Prioritas darurat)<br>• **Barang Bernilai Tinggi (Declared Value ≥ Rp 1.000.000)**: 25 poin<br>• **Barang Bernilai Standar**: 15 poin<br>• **Barang Tanpa Deklarasi Nilai**: 10 poin |
| **Lama Menunggu (Waiting Time)** | **15 Poin** | Waktu sejak barang masuk gudang:<br>• Menunggu ≥ 48 Jam: 15 poin<br>• Menunggu 24 - 47 Jam: 12 poin<br>• Menunggu 12 - 23 Jam: 8 poin<br>• Menunggu 6 - 11 Jam: 5 poin<br>• Menunggu < 6 Jam: 3 poin |
| **Karakteristik Muatan (Weight/Volume)** | **15 Poin** | Rasio beban fisik dan densitas ruang muat:<br>• Berat Efektif ≥ 100 kg: 15 poin<br>• Berat Efektif 30 - 99 kg: 12 poin<br>• Berat Efektif 10 - 29 kg: 8 poin<br>• Berat Efektif < 10 kg: 5 poin |

---

## 2. Struktur Data Breakdown

Setiap kali skor dihitung oleh `App\Services\PriorityScoringService`, hasilnya disimpan dalam kolom `priority_score` (angka desimal/integer) dan `priority_breakdown` (JSON) pada tabel `shipments`.

### Contoh JSON Output:
```json
{
  "service_score": 40,
  "urgency_score": 25,
  "waiting_score": 12,
  "weight_volume_score": 8,
  "total": 85,
  "calculated_at": "2026-11-06T11:45:00+07:00"
}
```

Paket-paket dalam status `dalam_persiapan` diurutkan berdasarkan `priority_score DESC` sebelum dieksekusi oleh **Greedy Scheduling Algorithm**.
