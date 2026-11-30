<?php

return [
    'name' => 'Penugasan',

    /*
    |--------------------------------------------------------------------------
    | Pengelolaan Kinerja (PRD docs/05-prd_pengembangan_kinerja.md)
    |--------------------------------------------------------------------------
    | Seluruh ambang aturan bisnis disimpan di sini, bukan di kode (NFR-1),
    | supaya bisa disesuaikan setelah uji coba tanpa rilis ulang logika.
    */
    'kinerja' => [
        // K-11: periode pertama (YYYY-MM) yang dinilai dengan model baru.
        // Tugas yang jatuh tempo sebelum periode ini tidak ikut rekap.
        'berlaku_mulai' => env('KINERJA_BERLAKU_MULAI', '2027-01'),

        // false = SOP belum ditetapkan Kaban; penilaian & laporan berlabel "uji coba".
        'sop_berlaku' => (bool) env('KINERJA_SOP_BERLAKU', false),

        // BR-1: periode bulan N ditutup pada tanggal ini di bulan N+1 (pukul 23:59:59).
        'tanggal_penutupan' => 5,

        // FR-1.6: rencana aksi bulan N masih bisa diisi sampai tanggal ini di bulan N.
        'batas_isi_rencana_aksi' => 5,

        // BR-2a: jam deadline bila pengguna hanya mengisi tanggal.
        'jam_deadline_bawaan' => '23:59:59',

        // BR-5: ambang rekomendasi rating hasil kerja (persen / jumlah tugas).
        'rekomendasi' => [
            'ambang_tepat_waktu_min' => 80,
            'ambang_kualitas_di_bawah_maks' => 20,
            'ambang_kualitas_di_atas_min' => 50,
            'minimal_tugas_di_atas' => 3,
        ],
    ],
];
