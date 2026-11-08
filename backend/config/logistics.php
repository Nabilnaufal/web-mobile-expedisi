<?php

return [
    'hub' => [
        'name' => 'Hub Utama MMTC Medan',
        'province' => 'Sumatera Utara',
        'zone_code' => 'MMTC',
        'address' => 'Komplek MMTC Pancing, Medan Estate, Deli Serdang',
        'latitude' => 3.5947,
        'longitude' => 98.7144,
    ],

    'pickup' => [
        'max_distance_km' => 30,
    ],

    // Tahap awal operasional: satu hub utama di MMTC. Koridor lain sudah didukung
    // oleh RoutePlanningService agar ekspansi antar-provinsi tidak mengubah algoritma inti.
    'active_provinces' => [
        'Aceh', 'Nanggroe Aceh Darussalam', 'Sumatera Utara', 'Sumut',
        'Sumatera Barat', 'Sumbar', 'Riau', 'Kepulauan Riau',
        'Jambi', 'Sumatera Selatan', 'Sumsel', 'Bengkulu', 'Lampung',
        'Bangka Belitung',
    ],

    // Full load berarti salah satu batas fisik truk (berat atau volume) sudah tercapai.
    // Truk route-optimized tidak boleh ditandai siap berangkat sebelum kondisi ini terpenuhi.
    'dispatch' => [
        'require_full_load' => true,
        'min_packages' => 2,
    ],
];
