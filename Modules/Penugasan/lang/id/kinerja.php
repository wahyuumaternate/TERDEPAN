<?php

/*
| Templat kalimat realisasi laporan bulanan (PRD FR-7.3). Ubah di sini tanpa mengubah kode.
| :total = jumlah capaian, :satuan = satuan target, :jumlah = banyak tugas, :daftar = "(1) …; (2) …".
*/
return [
    'realisasi' => [
        'per_satuan' => 'telah disusun :total :satuan: :daftar',
        'tanpa_target' => 'telah menyelesaikan :jumlah tugas: :daftar',
        'penghubung_kelompok' => '; serta ',
        'butir' => '(:nomor) :nama',
        'pemisah_butir' => '; ',
    ],
    'belum_ada_realisasi' => 'Belum ada realisasi',
    'belum_ditetapkan' => 'Belum ditetapkan',
];
